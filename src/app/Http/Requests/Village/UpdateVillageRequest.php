<?php

declare(strict_types=1);

namespace App\Http\Requests\Village;

use App\Models\Village;
use Illuminate\Contracts\Validation\ValidationRule;

class UpdateVillageRequest extends VillageRequest
{
    public function authorize(): bool
    {
        $village = $this->target();

        return $village instanceof Village && ($this->user()?->can('update', $village) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->villageRules();
    }
}
