<?php

namespace App\Http\Controllers;

class DemoController extends Controller
{
    public function index()
    {
        abort_unless(config('zoolens.demo_mode'), 404);

        $names = config('zoolens.names_id');

        $samples = collect(config('zoolens.demo_samples'))
            ->map(fn ($sample, $key) => [
                'key' => $key,
                'class_id' => $sample['class_id'],
                'name' => $names[$sample['class_id']] ?? ucfirst($key),
            ])
            ->values();

        return view('demo', ['samples' => $samples]);
    }
}