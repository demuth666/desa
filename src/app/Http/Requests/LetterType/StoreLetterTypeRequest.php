<?php

declare(strict_types=1);

namespace App\Http\Requests\LetterType;

use App\Models\LetterType;

class StoreLetterTypeRequest extends LetterTypeRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', LetterType::class) ?? false;
    }
}
