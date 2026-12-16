<?php

namespace App\Http\Controllers;

use App\Exceptions\AiServiceException;
use App\Http\Requests\ScanRequest;
use App\Models\User;
use App\Services\CollectionService;
use App\Services\FactsheetService;
use App\Services\FastApiClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class ScanController extends Controller
{
    public function store(
        ScanRequest $request,
        FastApiClient $ai,
        FactsheetService $factsheets,
        CollectionService $collection
    ) {
        try {
            $aiResult = $ai->predict($request->file('image'));
        } catch (AiServiceException $e) {
            Log::error('AI service error: ' . $e->getMessage());

            return response()->json([
                'status' => 'error',
                'code' => 'ai_unavailable',
                'message' => 'Error 503: backend FastAPI sedang down.',
                'demo_available' => (bool) config('zoolens.demo_mode'),
            ], 503);
        }

        return $this->respond($request->user(), $aiResult, $factsheets, $collection);
    }

    public function demo(Request $request, FactsheetService $factsheets, CollectionService $collection)
    {
        abort_unless(config('zoolens.demo_mode'), 404);

        $data = $request->validate([
            'sample' => ['required', Rule::in(array_keys(config('zoolens.demo_samples')))],
        ]);

        $sample = config('zoolens.demo_samples.' . $data['sample']);

        $aiResult = [
            'image_width' => config('zoolens.demo_image.width'),
            'image_height' => config('zoolens.demo_image.height'),
            'detections' => [[
                'class_id' => $sample['class_id'],
                'confidence' => $sample['confidence'],
                'bbox' => $sample['bbox'],
            ]],
        ];

        return $this->respond($request->user(), $aiResult, $factsheets, $collection, true);
    }

    private function respond(
        User $user,
        array $aiResult,
        FactsheetService $factsheets,
        CollectionService $collection,
        bool $demo = false
    ): JsonResponse {
        $detections = [];

        foreach ($aiResult['detections'] as $detection) {

            if ((int) $detection['class_id'] === 6) {
                $detections[] = [
                    'class_id' => 6,
                    'confidence' => $detection['confidence'],
                    'bbox' => $detection['bbox'],
                    'animal' => null,
                    'is_new_discovery' => false,
                    'badge' => null,
                ];

                continue;
            }

            $animal = $factsheets->findByClassId($detection['class_id']);

            if ($animal === null) {
                continue;
            }

            // Mode demo hanya tampilan: tidak disimpan ke History maupun koleksi.
            if ($demo) {
                $outcome = ['is_new_discovery' => false, 'badge' => null];
            } else {
                $outcome = $collection->record(
                    $user,
                    $animal,
                    $detection,
                    $aiResult['image_width'],
                    $aiResult['image_height']
                );
            }

            $detections[] = [
                'class_id' => $detection['class_id'],
                'confidence' => $detection['confidence'],
                'bbox' => $detection['bbox'],
                'animal' => $factsheets->format($animal),
                'is_new_discovery' => $outcome['is_new_discovery'],
                'badge' => $outcome['badge'],
            ];
        }

        if ($detections === []) {
            return response()->json([
                'status' => 'error',
                'code' => 'no_animal_detected',
                'message' => 'Satwa tidak dikenali.',
            ], 422);
        }

        $response = [
            'status' => 'success',
            'demo' => $demo,
            'image' => [
                'width' => $aiResult['image_width'],
                'height' => $aiResult['image_height'],
            ],
            'detections' => $detections,
            'progress' => $collection->progress($user),
        ];

        if ($demo) {
            $response['message'] = 'Mode demo: ini hasil contoh, bukan deteksi AI.';
        }

        return response()->json($response);
    }
}
