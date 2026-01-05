<?php
namespace App\Modules\Cart\Http\Middleware;

use App\Models\Cart;
use App\Modules\Cart\Services\CartService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class CartSessionMiddleware
{
    protected $cartService;

    public function __construct(CartService $cartService)
    {
        $this->cartService = $cartService;
    }

    public function handle(Request $request, Closure $next)
    {
        if (! Auth::check()) {
            $this->initializeGuestCart($request);
        } else {
            $this->handleUserCart($request);
        }

        return $next($request);
    }

    protected function initializeGuestCart(Request $request)
    {
        $sessionId       = Session::getId();
        $guestIdentifier = Session::get('cart_guest_identifier');

        if (! $guestIdentifier) {
            $guestIdentifier = Cart::generateGuestIdentifier();
            Session::put('cart_guest_identifier', $guestIdentifier);
        }

        $cart = Cart::getOrCreateForGuest($sessionId, $guestIdentifier);
        Session::put('cart_id', $cart->id);
    }

    protected function handleUserCart(Request $request)
    {
        $userId = Auth::id();

        $justLoggedIn = Session::get('user_just_logged_in', false);

        if ($justLoggedIn) {
            $this->cartService->mergeGuestCartWithUserCart($userId);
            Session::forget('user_just_logged_in');
        }

        $cart = Cart::getOrCreateForUser($userId);
        Session::put('cart_id', $cart->id);
    }

    public static function markUserJustLoggedIn()
    {
        Session::put('user_just_logged_in', true);
    }

    public static function cleanupExpiredCarts()
    {
        $deletedCount = Cart::whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->delete();

        return $deletedCount;
    }
}
