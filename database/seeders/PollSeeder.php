<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Poll;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\ShortLink;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class PollSeeder extends Seeder
{
    public function run(): void
    {
        $path = base_path('media/polls.json');
        $items = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);

        $categories = Category::all()->keyBy('normalized_title');

        DB::transaction(function () use ($items, $categories): void {
            foreach ($items as $item) {
                $catKey = Category::normalize($item['category']);
                $category = $categories->get($catKey)
                    ?? Category::firstOrCreate(
                        ['normalized_title' => $catKey],
                        ['title' => trim($item['category'])]
                    );

                $poll = Poll::create([
                    'title' => $item['title'],
                    'description' => $item['description'],
                    'category_id' => $category->id,
                    'status' => $item['status'],
                    'starts_at' => $item['starts_at'] ? CarbonImmutable::parse($item['starts_at'])->setTimezone('UTC') : null,
                    'ends_at' => $item['ends_at'] ? CarbonImmutable::parse($item['ends_at'])->setTimezone('UTC') : null,
                ]);

                foreach ($item['questions'] as $qIndex => $qData) {
                    $question = Question::create([
                        'poll_id' => $poll->id,
                        'type' => $qData['type'],
                        'text' => $qData['text'],
                        'is_required' => (bool) ($qData['required'] ?? true),
                        'sort_order' => $qIndex + 1,
                        'min_choices' => $qData['min_choices'] ?? null,
                        'max_choices' => $qData['max_choices'] ?? null,
                        'scale_max' => $qData['scale_max'] ?? null,
                    ]);

                    if (! empty($qData['options']) && is_array($qData['options'])) {
                        foreach ($qData['options'] as $oIndex => $optText) {
                            QuestionOption::create([
                                'question_id' => $question->id,
                                'text' => trim($optText),
                                'normalized_text' => QuestionOption::normalize($optText),
                                'sort_order' => $oIndex + 1,
                            ]);
                        }
                    }
                }

                // Создаём стартовую короткую ссылку для опубликованных и закрытых опросов
                if ($poll->status !== Poll::STATUS_DRAFT) {
                    ShortLink::create([
                        'poll_id' => $poll->id,
                        'code' => $this->generateVariantCode(),
                        'name' => 'Основная ссылка',
                        'is_active' => true,
                    ]);
                }
            }
        });
    }

    private function generateVariantCode(): string
    {
        $alphabet = config('polls.code_alphabet');
        $length = (int) config('polls.code_length');
        $maxIdx = strlen($alphabet) - 1;

        do {
            $code = '';
            for ($i = 0; $i < $length; $i++) {
                $code .= $alphabet[random_int(0, $maxIdx)];
            }
        } while (ShortLink::withTrashed()->where('code', $code)->exists());

        return $code;
    }
}
