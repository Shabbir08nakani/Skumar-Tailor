<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesQuantities;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Stock in, stock out and adjustment. The route says which one. */
class StockMovementRequest extends FormRequest
{
    use ValidatesQuantities;

    public function authorize(): bool
    {
        $ability = ['stock-in' => 'stockIn', 'stock-out' => 'stockOut', 'adjust' => 'adjust'][$this->action()];

        return Gate::allows($ability, $this->route('item'));
    }

    public function movementType(): string
    {
        return match ($this->action()) {
            'stock-in' => 'in',
            'stock-out' => 'out',
            default => $this->validated('direction') === 'increase' ? 'adjust_in' : 'adjust_out',
        };
    }

    public function rules(): array
    {
        $today = now('Asia/Kolkata')->toDateString();
        $adjusting = $this->action() === 'adjust';

        return [
            'quantity' => ['required', 'gt:0', ...$this->quantityRules($this->route('item')->unit)],
            'moved_on' => ['required', 'date_format:Y-m-d', "before_or_equal:$today"],
            // Stock coming in needs no explanation; anything else does.
            'reason' => [$this->action() === 'stock-in' ? 'nullable' : 'required', 'string', 'max:500'],
            'reference' => ['nullable', 'string', 'max:100'],
            'direction' => $adjusting ? ['required', 'in:increase,decrease'] : ['prohibited'],
            'corrects_movement_id' => $adjusting ? ['nullable', 'integer'] : ['prohibited'],
        ];
    }

    private function action(): string
    {
        return basename($this->path());
    }
}
