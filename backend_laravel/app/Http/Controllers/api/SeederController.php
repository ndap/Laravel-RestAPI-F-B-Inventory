<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Expense;
use App\Models\Item;
use App\Models\Role;
use App\Models\StoreLocation;
use Illuminate\Http\Request;

class SeederController extends Controller
{
    public function index() {
        $area = Area::all();
        $storeLocation = StoreLocation::all();
        $role = Role::all();
        $expense = Expense::all();
        $item = Item::all();

        return response()->json([
            'area' => $area,
            'storeLocation' => $storeLocation,
            'role' => $role,
            'expense' => $expense,
            'item' => $item,
        ]);
    }
}
