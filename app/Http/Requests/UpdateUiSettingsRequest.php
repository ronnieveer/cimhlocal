<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUiSettingsRequest extends FormRequest
{
    /** Presentation-only values shared with the frontend customizer. */
    public const TABLE_ROW_DENSITIES = ['default', 'compact', 'comfortable'];

    public const FORM_LAYOUTS = ['default', 'compact', 'medium'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tableRowDensity' => ['sometimes', 'string', 'in:'.implode(',', self::TABLE_ROW_DENSITIES)],
            'formLayout' => ['sometimes', 'string', 'in:'.implode(',', self::FORM_LAYOUTS)],
            'tableCellBorders' => ['sometimes', 'boolean'],
        ];
    }
}
