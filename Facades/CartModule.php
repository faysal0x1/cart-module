<?php
namespace App\Modules\Cart\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static array getOrCreateCart(?string $sessionId = null, ?int $userId = null)
 * @method static array addItem(int $productId, int $quantity = 1, array $options = [], ?string $sessionId = null, ?int $userId = null)
 * @method static array updateItem(int $itemId, int $quantity)
 * @method static array removeItem(int $itemId)
 * @method static array clearCart(int $cartId)
 * @method static array getCart(int $cartId)
 */
class CartModule extends Facade
{
    protected static function getFacadeAccessor()
    {
        return 'modules.cart.service';
    }
}