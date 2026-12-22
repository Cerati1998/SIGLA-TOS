<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/**
 * A photo of an inspection or a checkpoint sent by the photo queue of the phone, already compressed, with its thumbnail
 * (T147). `upload_id` is the same in every retry, so a photo is saved once. `age` is how many seconds ago it was taken:
 * the phone counts them, so its clock does not need to be right.
 */
class StorePhotoRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'upload_id' => ['required', 'uuid'],
            'photo' => ['required', 'image', 'mimes:jpg,jpeg', 'max:3072'],
            'thumbnail' => ['required', 'image', 'mimes:jpg,jpeg', 'max:512'],
            'step_id' => ['nullable', 'integer'],
            'replaced_photo_id' => ['nullable', 'integer'],
            'age' => ['nullable', 'integer', 'min:0', 'max:31536000'],
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photo.*' => 'La foto no es válida. Tómala otra vez.',
            'thumbnail.*' => 'La foto no es válida. Tómala otra vez.',
        ];
    }

    public function photo(): UploadedFile
    {
        /** @var UploadedFile */
        return $this->file('photo');
    }

    public function thumbnail(): UploadedFile
    {
        /** @var UploadedFile */
        return $this->file('thumbnail');
    }

    public function uploadId(): string
    {
        return $this->string('upload_id')->lower()->toString();
    }

    public function stepId(): ?int
    {
        return $this->filled('step_id') ? $this->integer('step_id') : null;
    }

    public function replacedPhotoId(): ?int
    {
        return $this->filled('replaced_photo_id') ? $this->integer('replaced_photo_id') : null;
    }

    /**
     * Get when the photo was taken, on the clock of the server.
     */
    public function takenAt(): CarbonImmutable
    {
        return CarbonImmutable::now()->subSeconds($this->integer('age'));
    }
}
