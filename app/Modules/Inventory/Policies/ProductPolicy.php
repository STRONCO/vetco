<?php

namespace App\Modules\Inventory\Policies;

use App\Models\User;
use App\Modules\Inventory\Models\Product;

class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff() && $user->can('inventory.products.view');
    }

    public function create(User $user): bool
    {
        return $user->isStaff() && $user->can('inventory.products.manage');
    }

    public function update(User $user, Product $product): bool
    {
        return $user->isStaff()
            && $user->belongsToClinic($product->clinic_id)
            && $user->can('inventory.products.manage');
    }

    public function adjustStock(User $user, Product $product): bool
    {
        return $user->isStaff()
            && $user->belongsToClinic($product->clinic_id)
            && $user->can('inventory.stock.adjust');
    }
}
