<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ExpenseResource;
use App\Models\Expense;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if (!$user->canAction('expense_view')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $expenses = Expense::all();
        return ExpenseResource::collection($expenses);
    }

    public function show(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->canAction('expense_view')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $expense = Expense::findOrFail($id);
        return new ExpenseResource($expense);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if (!$user->canAction('expense_manage')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $validated = $request->validate([
            'expense_name' => 'required|string|unique:expenses,expense_name',
        ]);

        $expense = Expense::create([
            'expense_name' => $request->expense_name,
        ]);

        return response()->json([
            'message' => 'Expense created',
            'data' => new ExpenseResource($expense)
        ]);
    }

    public function update(Request $request, $id)
    {
        $user = $request->user();
        if (!$user->canAction('expense_manage')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $expense = Expense::findOrFail($id);

        $validated = $request->validate([
            'expense_name' => 'required|string|unique:expenses,expense_name,' . $expense->expense_id . ',expense_id',
        ]);

        $expense->expense_name = $request->expense_name;
        $expense->save();

        return response()->json([
            'message' => 'Expense updated',
            'data' => new ExpenseResource($expense)
        ]);
    }
}
