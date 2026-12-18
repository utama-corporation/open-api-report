<?php

namespace App\Http\Requests;

class GenerateBongkarSusunReportRequest extends BaseReportRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'no_bongkar_susun' => ['required', 'string', 'max:50'],
        ];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        if (! $this->filled('no_bongkar_susun') && $this->filled('NoBongkarSusun')) {
            $this->merge(['no_bongkar_susun' => $this->input('NoBongkarSusun')]);
        }
    }

    public function noBongkarSusun(): string
    {
        return trim((string) $this->input('no_bongkar_susun'));
    }
}
