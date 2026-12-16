<?php

namespace App\Http\Requests;

use App\Services\TvDisplayService;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTvDisplayRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'video' => ['nullable', 'file', 'mimes:mp4', 'max:'.TvDisplayService::MAX_VIDEO_KILOBYTES],
            'running_text' => ['required', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'video.mimes' => 'Video harus berformat MP4.',
            'video.max' => 'Ukuran video maksimal '.TvDisplayService::MAX_VIDEO_MEGABYTES.' MB.',
            'running_text.required' => 'Running text wajib diisi.',
        ];
    }
}
