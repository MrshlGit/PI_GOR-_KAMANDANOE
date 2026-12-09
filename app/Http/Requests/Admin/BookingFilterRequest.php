<?php

namespace App\Http\Requests\Admin;

use App\Models\Admin\Booking;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookingFilterRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $tab = $this->query('tab', 'lapangan');

        if (! is_string($tab) || ! in_array($tab, ['lapangan', 'turnamen', 'alat', 'makanan'], true)) {
            $this->merge(['tab' => 'lapangan']);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tab' => ['nullable', Rule::in(['lapangan', 'turnamen', 'alat', 'makanan'])],
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_merge(Booking::STATUS, ['menunggu_verifikasi']))],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'id_lapangan' => ['nullable', 'string', 'exists:lapangan,id_lapangan'],
        ];
    }
}
