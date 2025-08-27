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
        $query = Expense::query();

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($searchQuery) use ($search) {
                $searchQuery->where('expense_id', 'like', '%' . $search . '%')
                    ->orWhere('expense_name', 'like', '%' . $search . '%');
            });
        }

        // Filter by isActive
        if ($request->has('isActive') && $request->isActive !== '') {
            $query->where('isActive', $request->isActive);
        }

        // Filter by created date range
        if ($request->has('start_date') && $request->start_date) {
            $query->where('created_at', '>=', $request->start_date);
        }

        if ($request->has('end_date') && $request->end_date) {
            $query->where('created_at', '<=', $request->end_date);
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $expenses = $query->paginate($perPage);

        return response()->json([
            'data' => ExpenseResource::collection($expenses),
            'pagination' => [
                'current_page' => $expenses->currentPage(),
                'last_page' => $expenses->lastPage(),
                'per_page' => $expenses->perPage(),
                'total' => $expenses->total(),
            ]
        ]);
    }

    public function show(Request $request, $id)
    {
        $expense = Expense::findOrFail($id);
        return new ExpenseResource($expense);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if (!$user->canAction('create_expense')) {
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
        if (!$user->canAction('edit_expense')) {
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
