<?php

namespace App\Http\Controllers;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class VideoUploadController extends Controller
{
    public function upload(Request $request)
    {
        $request->validate(['video' => 'required|file|mimes:mp4,mov,avi,mkv']);

        try{
            $file = $request->file('video');
            $fileName = $file->getClientOriginalName();

            Storage::disk('s3')->putFileAs('', $file, $fileName);

            return response()->json([
                'uploaded' => true,
                'video_key' => $fileName,
            ]);
        } catch (Exception $exception) {
            return response()->json([
                'uploaded' => false,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
