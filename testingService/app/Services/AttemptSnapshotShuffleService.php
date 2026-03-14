<?php

namespace App\Services;

class AttemptSnapshotShuffleService
{
    public function apply(array $snapshotItems, array $settings, string $seed): array
    {
        $shuffleQuestions = (bool) ($settings['shuffle_questions'] ?? false);
        $shuffleOptions = (bool) ($settings['shuffle_options'] ?? false);
        $items = array_values($snapshotItems);

        if (!$shuffleQuestions && !$shuffleOptions) {
            return $items;
        }

        if ($shuffleQuestions) {
            $items = $this->stableShuffle(
                $items,
                $seed.'|questions',
                static fn (array $item, int $index): string => (string) (
                    $item['item_id'] ?? $item['question_id'] ?? $index
                ),
            );
        }

        $normalized = [];
        foreach ($items as $index => $item) {
            if (!is_array($item)) {
                continue;
            }

            if ($shuffleQuestions) {
                $item['order'] = $index;
            }

            if ($shuffleOptions && is_array($item['options'] ?? null)) {
                $optionSeed = $seed.'|options|'.($item['item_id'] ?? $item['question_id'] ?? $index);
                $shuffledOptions = $this->stableShuffle(
                    array_values($item['options']),
                    $optionSeed,
                    static fn (array $option, int $optionIndex): string => (string) (
                        $option['option_id'] ?? $option['id'] ?? $optionIndex
                    ),
                );

                $item['options'] = $this->normalizeOptionOrder($shuffledOptions);
            }

            $normalized[] = $item;
        }

        return $normalized;
    }

    /**
     * @param array<int, array> $items
     * @param callable(array, int): string $identity
     * @return array<int, array>
     */
    private function stableShuffle(array $items, string $seed, callable $identity): array
    {
        $decorated = [];

        foreach (array_values($items) as $index => $item) {
            if (!is_array($item)) {
                continue;
            }

            $decorated[] = [
                'hash' => hash('sha256', $seed.'|'.$identity($item, $index).'|'.$index),
                'index' => $index,
                'item' => $item,
            ];
        }

        usort($decorated, static function (array $left, array $right): int {
            $hashCompare = $left['hash'] <=> $right['hash'];
            if ($hashCompare !== 0) {
                return $hashCompare;
            }

            return $left['index'] <=> $right['index'];
        });

        return array_values(array_map(static fn (array $entry): array => $entry['item'], $decorated));
    }

    private function normalizeOptionOrder(array $options): array
    {
        $normalized = [];

        foreach (array_values($options) as $index => $option) {
            if (!is_array($option)) {
                continue;
            }

            if (!array_key_exists('option_id', $option) && array_key_exists('id', $option)) {
                $option['option_id'] = $option['id'];
            }

            if (!array_key_exists('id', $option) && array_key_exists('option_id', $option)) {
                $option['id'] = $option['option_id'];
            }

            $option['order'] = $index;
            $normalized[] = $option;
        }

        return $normalized;
    }
}
