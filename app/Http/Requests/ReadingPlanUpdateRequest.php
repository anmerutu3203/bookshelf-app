<?php

namespace App\Http\Requests;

use App\Models\ReadingPlan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * 編集で変更できるのは期日だけ。
 */
class ReadingPlanUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'target_date' => ['required', 'date', 'after_or_equal:today'],
        ];
    }

    /**
     * 期限切れの計画は期日を延ばすと読書中に戻るため、同じ書籍の読書中の計画と重複しないか確認する。
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var ReadingPlan $plan */
                $plan = $this->route('plan');

                // 他人の計画は判定せず、Policy の 403 に任せる
                if ($plan->user_id === $this->user()->id && $plan->isBlockedFromResuming()) {
                    $validator->errors()->add('target_date', 'この書籍はすでに進行中の読書計画が存在します。');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'target_date.required' => '期日は必須です。',
            'target_date.date' => '期日は有効な日付形式で入力してください。',
            'target_date.after_or_equal' => '今日以降の日付を指定してください。',
        ];
    }
}
