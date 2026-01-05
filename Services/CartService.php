<?php
namespace App\Modules\Cart\Services;

use App\Modules\Cart\Models\Cart;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class CartService
{
    public function getOrCreateCart(?string $sessionId = null, ?int $userId = null): Cart
    {
        if ($userId === null && Auth::check()) {
            $userId = (int) Auth::id();
        }

        // Use Eloquent's `where` and `when` to build the query
        $cart = Cart::when($userId, fn($q) => $q->where('user_id', $userId))
            ->when(! $userId && $sessionId, fn($q) => $q->where('session_id', $sessionId))
            ->first();

        // If no cart found, create a new one
        if (! $cart) {
            $cart = Cart::create([
                'user_id'    => $userId,
                'session_id' => $userId ? null : $sessionId,
                'currency'   => 'BDT',
            ]);
        }

        return $cart;
    }

    public function mergeGuestCartWithUserCart(int $userId): void
    {
        $sessionId       = Session::getId();
        $guestIdentifier = Session::get('cart_guest_identifier');

        $userCartId = DB::table('carts')->where('user_id', $userId)->value('id');
        if (! $userCartId) {
            $userCartId = DB::table('carts')->insertGetId([
                'user_id'    => $userId,
                'currency'   => 'BDT',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $guestCart = DB::table('carts')
            ->when($guestIdentifier, fn($q) => $q->orWhere('guest_identifier', $guestIdentifier))
            ->orWhere('session_id', $sessionId)
            ->whereNull('user_id')
            ->orderByDesc('id')
            ->first();

        if (! $guestCart) {
            return;
        }

        $guestCartId = (int) $guestCart->id;

        $guestItems = DB::table('cart_items')->where('cart_id', $guestCartId)->get();
        foreach ($guestItems as $gi) {
            $existing = DB::table('cart_items')
                ->where('cart_id', $userCartId)
                ->where('product_id', $gi->product_id)
                ->where('color', $gi->color)
                ->where('size', $gi->size)
                ->where('variation', $gi->variation)
                ->first();

            if ($existing) {
                $newQty = (int) $existing->quantity + (int) $gi->quantity;
                $unit   = (float) ($existing->unit_price ?? $gi->unit_price ?? 0);
                DB::table('cart_items')->where('id', $existing->id)->update([
                    'quantity'    => $newQty,
                    'unit_price'  => $unit,
                    'total_price' => $unit * $newQty,
                    'updated_at'  => now(),
                ]);
                DB::table('cart_items')->where('id', $gi->id)->delete();
            } else {
                DB::table('cart_items')->where('id', $gi->id)->update([
                    'cart_id'    => $userCartId,
                    'updated_at' => now(),
                ]);
            }
        }

        // Delete guest cart record
        DB::table('carts')->where('id', $guestCartId)->delete();

        // Recalculate subtotal/total for user cart
        $items    = DB::table('cart_items')->where('cart_id', $userCartId)->get();
        $subtotal = 0;
        foreach ($items as $it) {
            $line = isset($it->total_price) ? (float) $it->total_price : ((float) ($it->unit_price ?? 0) * (int) $it->quantity);
            $subtotal += $line;
        }
        DB::table('carts')->where('id', $userCartId)->update([
            'subtotal'     => $subtotal,
            'total_amount' => $subtotal,
            'updated_at'   => now(),
        ]);
    }

    public function addItem(int $productId, int $quantity = 1, array $options = [], ?string $sessionId = null, ?int $userId = null): array
    {
        $cart      = $this->getOrCreateCart($sessionId, $userId);
        $now       = now();
        $unitPrice = (float) (DB::table('products')->where('id', $productId)->value('final_price') ?? 0);
        $item      = DB::table('cart_items')
            ->where('cart_id', $cart['id'])
            ->where('product_id', $productId)
            ->first();
        if ($item) {
            $newQty             = (int) $item->quantity + $quantity;
            $effectiveUnitPrice = (float) ($item->unit_price ?? $unitPrice);
            DB::table('cart_items')->where('id', $item->id)->update([
                'quantity'    => $newQty,
                'unit_price'  => $effectiveUnitPrice,
                'total_price' => $effectiveUnitPrice * $newQty,
                'updated_at'  => $now,
            ]);
        } else {
            DB::table('cart_items')->insert([
                'cart_id'     => $cart['id'],
                'product_id'  => $productId,
                'quantity'    => $quantity,
                'unit_price'  => $options['unit_price'] ?? $unitPrice,
                'total_price' => ($options['unit_price'] ?? $unitPrice) * $quantity,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }
        return $this->getCart($cart['id']);
    }

    public function updateItem(int $itemId, int $quantity): array
    {
        $now = now();
        if ($quantity <= 0) {
            DB::table('cart_items')->where('id', $itemId)->delete();
        } else {
            $unitPrice = (float) DB::table('cart_items')->where('id', $itemId)->value('unit_price');
            DB::table('cart_items')->where('id', $itemId)->update([
                'quantity'    => $quantity,
                'total_price' => $unitPrice * $quantity,
                'updated_at'  => $now,
            ]);
        }
        $cartId = (int) DB::table('cart_items')->where('id', $itemId)->value('cart_id');
        return $this->getCart($cartId);
    }

    public function removeItem(int $itemId): array
    {
        $cartId = (int) DB::table('cart_items')->where('id', $itemId)->value('cart_id');
        DB::table('cart_items')->where('id', $itemId)->delete();
        return $this->getCart($cartId);
    }

    public function clearCart(int $cartId): array
    {
        DB::table('cart_items')->where('cart_id', $cartId)->delete();
        return $this->getCart($cartId);
    }

    public function getCart(int $cartId): array
    {
        $cart  = (array) DB::table('carts')->where('id', $cartId)->first();
        $items = DB::table('cart_items')
            ->leftJoin('products', 'cart_items.product_id', '=', 'products.id')
            ->where('cart_items.cart_id', $cartId)
            ->select(
                'cart_items.*',
                'products.name as product_name',
                'products.final_price as product_final_price',
                'products.product_thumbnail as product_thumbnail'
            )
            ->get();

        $subtotal = 0;
        foreach ($items as $it) {
            $lineTotal = isset($it->total_price) ? (float) $it->total_price : ((float) ($it->unit_price ?? 0) * (int) $it->quantity);
            $subtotal += $lineTotal;
        }
        $cart['subtotal']     = $subtotal;
        $cart['total']        = $subtotal;       // extend with tax/shipping rules as needed
        $cart['total_amount'] = $subtotal;       // for frontend compatibility
        $cart['total_items']  = $items->count(); // for frontend compatibility

        // Map items with product details
        $cart['items'] = $items->map(function ($it) {
            $item            = (array) $it;
            $item['product'] = [
                'name'              => $it->product_name,
                'final_price'       => $it->product_final_price,
                'product_thumbnail' => $it->product_thumbnail,
            ];
            return $item;
        })->values()->all();

        return $cart;
    }

    public function addToCart(int $productId, int $quantity = 1, array $options = [], ?string $sessionId = null, ?int $userId = null): array
    {
        try {
            $cart   = $this->getOrCreateCart($sessionId, $userId);
            $result = $this->addItem($productId, $quantity, $options, $sessionId, $userId);

            return [
                'success' => true,
                'message' => 'Item added to cart successfully',
                'cart'    => $result,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to add item to cart: ' . $e->getMessage(),
            ];
        }
    }
}
