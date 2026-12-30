<?php

namespace App\Http\Requests\Farmer;

use Illuminate\Foundation\Http\FormRequest;

class ShareAssociationRecordsRequest extends FormRequest
{
    public function rules(): array
    {
        return ['share' => 'required|boolean'];
    }
}
