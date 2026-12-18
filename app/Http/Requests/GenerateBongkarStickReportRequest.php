<?php

namespace App\Http\Requests;

class GenerateBongkarStickReportRequest extends BaseReportRequest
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
            'no_bongkar_stick' => ['required', 'string', 'max:50'],
        ];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        if (! $this->filled('no_bongkar_stick') && $this->filled('NoBongkarStick')) {
            $this->merge(['no_bongkar_stick' => $this->input('NoBongkarStick')]);
        }
    }

    public function noBongkarStick(): string
    {
        $value = trim((string) $this->input('no_bongkar_stick'));

        if (preg_match('/^K\.(\d{1,5})$/i', $value, $matches) === 1) {
            return 'K.'.str_pad($matches[1], 6, '0', STR_PAD_LEFT);
        }

        return $value;
    }
}
