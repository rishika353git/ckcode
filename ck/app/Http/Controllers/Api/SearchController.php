<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Court;
use App\Models\SubCourt;
use Illuminate\Support\Facades\Auth;

class SearchController extends Controller
{


public function search(Request $request)
{
    try {
        $search = trim($request->input('search', ''));
        $courtId = $request->input('court_id');
        $courtId = $courtId !== null ? (int)$courtId : null;

        // Initialize Courts query
        $courtsQuery = Court::query();

        // Apply court_id filter if provided
        if ($courtId) {
            $courtsQuery->where('id', $courtId);
        }

        // Apply search filter if provided
        if ($search !== '') {
            $courtsQuery->where('name', 'LIKE', "%$search%");
        }

        $courts = $courtsQuery->get();

        // Initialize SubCourts query
        $subCourtsQuery = SubCourt::query();

        // Apply court_id filter if provided
        if ($courtId) {
            $subCourtsQuery->where('court_id', $courtId);
        }

        // Apply search filter if provided
        if ($search !== '') {
            $subCourtsQuery->where('name', 'LIKE', "%$search%");
        }

        $subCourts = $subCourtsQuery->get();

        // If nothing found, return 404
        if ($courts->isEmpty() && $subCourts->isEmpty()) {
            return response()->json([
                'responseCode' => '404',
                'responseMessage' => 'No records found',
                'responseType' => 'error',
                'courts' => [],
                'subCourts' => []
            ], 200);
        }

        // Return matched results
        return response()->json([
            'responseCode' => '200',
            'responseMessage' => count($courts) . ' Court(s) found & ' . count($subCourts) . ' SubCourt(s) found',
            'responseType' => 'success',
            'courts' => $courts,
            'subCourts' => $subCourts
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'responseCode' => '401',
            'responseMessage' => 'An error occurred: ' . $e->getMessage(),
            'responseType' => 'error'
        ], 200);
    }
}





}
