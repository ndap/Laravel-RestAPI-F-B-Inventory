<?php

namespace Database\Seeders;

use App\Models\MaterialRequestDetail;
use App\Models\MaterialRequest;
use App\Models\Item;
use Illuminate\Database\Seeder;

class MaterialRequestDetailSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        try {
            // Get existing material requests and items
            $materialRequests = MaterialRequest::all();
            $items = Item::where('isActive', true)->get();
            
            if ($materialRequests->isEmpty()) {
                return;
            }
            
            if ($items->isEmpty()) {
                return;
            }

            $detailCounter = 1;

            // Create details for each material request
            foreach ($materialRequests as $request) {
                // Randomly assign 1-4 items per request
                $itemCount = rand(1, 4);
                $selectedItems = $items->random($itemCount);
                
                foreach ($selectedItems as $item) {
                    $detailId = 'MRD-' . str_pad($detailCounter, 3, '0', STR_PAD_LEFT);
                    
                    MaterialRequestDetail::create([
                        'material_request_detail_id' => $detailId,
                        'material_request_id' => $request->material_request_id,
                        'item_id' => $item->item_id,
                        'quantity' => rand(5, 50), // Random quantity between 5-50
                        'created_at' => $request->created_at,
                        'updated_at' => $request->updated_at,
                    ]);
                    
                    $detailCounter++;
                }
            }

            // Additional specific details for better testing data
            $specificDetails = [
                [
                    'material_request_detail_id' => 'MRD-' . str_pad($detailCounter, 3, '0', STR_PAD_LEFT),
                    'material_request_id' => 'MR-001',
                    'item_id' => $items->first()->item_id,
                    'quantity' => 25,
                ],
                [
                    'material_request_detail_id' => 'MRD-' . str_pad($detailCounter + 1, 3, '0', STR_PAD_LEFT),
                    'material_request_id' => 'MR-001',
                    'item_id' => $items->count() > 1 ? $items->skip(1)->first()->item_id : $items->first()->item_id,
                    'quantity' => 15,
                ],
                [
                    'material_request_detail_id' => 'MRD-' . str_pad($detailCounter + 2, 3, '0', STR_PAD_LEFT),
                    'material_request_id' => 'MR-002',
                    'item_id' => $items->first()->item_id,
                    'quantity' => 40,
                ],
                [
                    'material_request_detail_id' => 'MRD-' . str_pad($detailCounter + 3, 3, '0', STR_PAD_LEFT),
                    'material_request_id' => 'MR-003',
                    'item_id' => $items->count() > 2 ? $items->skip(2)->first()->item_id : $items->first()->item_id,
                    'quantity' => 30,
                ],
                [
                    'material_request_detail_id' => 'MRD-' . str_pad($detailCounter + 4, 3, '0', STR_PAD_LEFT),
                    'material_request_id' => 'MR-004',
                    'item_id' => $items->first()->item_id,
                    'quantity' => 20,
                ],
                [
                    'material_request_detail_id' => 'MRD-' . str_pad($detailCounter + 5, 3, '0', STR_PAD_LEFT),
                    'material_request_id' => 'MR-004',
                    'item_id' => $items->count() > 1 ? $items->skip(1)->first()->item_id : $items->first()->item_id,
                    'quantity' => 35,
                ],
                [
                    'material_request_detail_id' => 'MRD-' . str_pad($detailCounter + 6, 3, '0', STR_PAD_LEFT),
                    'material_request_id' => 'MR-005',
                    'item_id' => $items->count() > 3 ? $items->skip(3)->first()->item_id : $items->first()->item_id,
                    'quantity' => 10,
                ],
                [
                    'material_request_detail_id' => 'MRD-' . str_pad($detailCounter + 7, 3, '0', STR_PAD_LEFT),
                    'material_request_id' => 'MR-006',
                    'item_id' => $items->first()->item_id,
                    'quantity' => 45,
                ],
                [
                    'material_request_detail_id' => 'MRD-' . str_pad($detailCounter + 8, 3, '0', STR_PAD_LEFT),
                    'material_request_id' => 'MR-007',
                    'item_id' => $items->count() > 1 ? $items->skip(1)->first()->item_id : $items->first()->item_id,
                    'quantity' => 60,
                ],
                [
                    'material_request_detail_id' => 'MRD-' . str_pad($detailCounter + 9, 3, '0', STR_PAD_LEFT),
                    'material_request_id' => 'MR-008',
                    'item_id' => $items->count() > 2 ? $items->skip(2)->first()->item_id : $items->first()->item_id,
                    'quantity' => 100,
                ],
            ];

            foreach ($specificDetails as $detailData) {
                // Check if the detail doesn't already exist to avoid duplicates
                $exists = MaterialRequestDetail::where('material_request_id', $detailData['material_request_id'])
                    ->where('item_id', $detailData['item_id'])
                    ->exists();
                
                if (!$exists) {
                    $request = MaterialRequest::where('material_request_id', $detailData['material_request_id'])->first();
                    if ($request) {
                        $detailData['created_at'] = $request->created_at;
                        $detailData['updated_at'] = $request->updated_at;
                        
                        MaterialRequestDetail::create($detailData);
                    }
                }
            }

        } catch (\Exception $e) {
            throw $e;
        }
    }
}