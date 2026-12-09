<?php

declare(strict_types=1);

namespace App\Http\Requests\Village;

use App\Models\Village;
use Illuminate\Contracts\Validation\ValidationRule;

class StoreVillageRequest extends VillageRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Village::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->villageRules();
    }
}
