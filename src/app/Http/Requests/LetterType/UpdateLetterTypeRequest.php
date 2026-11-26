<?php

declare(strict_types=1);

namespace App\Http\Requests\LetterType;

class UpdateLetterTypeRequest extends LetterTypeRequest
{
    public function authorize(): bool
    {
        $letterType = $this->letterType();

        return $letterType !== null
            && ($this->user()?->can('update', $letterType) ?? false);
    }
}
