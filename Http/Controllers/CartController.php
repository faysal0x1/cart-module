<?php
namespace App\Modules\Cart\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Cart\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CartController extends Controller
{
    public function __construct(private CartService $service)
    {}

    public function show(Request $request)
    {
        $sessionId = $request->cookies->get('cart_session');
        $userId    = Auth::id();

        $cart = $this->service->getOrCreateCart($sessionId, $userId);
        return response()->json($cart);
    }

    public function add(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|integer',
            'quantity'   => 'nullable|integer|min:1',
        ]);

        $result = $this->service->addToCart(
            (int) $data['product_id'],
            (int) ($data['quantity'] ?? 1),
            [],
            $request->cookies->get('cart_session'),
            Auth::id()
        );

        if ($result['success']) {
            return response()->json($result['cart']);
        } else {
            return response()->json(['error' => $result['message']], 400);
        }
    }

    public function update(Request $request, int $itemId)
    {
        $data = $request->validate(['quantity' => 'required|integer']);
        $cart = $this->service->updateItem($itemId, (int) $data['quantity']);
        return back();
//        return response()->json($cart);
    }

    public function remove(int $itemId)
    {
        $cart = $this->service->removeItem($itemId);

        return back();
//        return response()->json($cart);
    }

    public function clear(Request $request)
    {
        $sessionId = $request->cookies->get('cart_session');
        $userId    = Auth::id();
        $cart      = $this->service->getOrCreateCart($sessionId, $userId);
        $cart      = $this->service->clearCart((int) $cart['id']);
        return response()->json($cart);
    }
}
