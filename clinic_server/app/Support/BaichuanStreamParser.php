<?php

namespace App\Support;

/** Keeps incomplete SSE lines and think tags across network chunks. */
class BaichuanStreamParser
{
    private string $buffer = '';

    private string $text = '';

    private bool $thinking = false;

    public bool $done = false;

    public ?string $finishReason = null;

    public function push(string $chunk, bool $final = false): array
    {
        $this->buffer .= $chunk;
        $events = [];
        while (($pos = strpos($this->buffer, "\n")) !== false) {
            $line = trim(substr($this->buffer, 0, $pos));
            $this->buffer = substr($this->buffer, $pos + 1);
            array_push($events, ...$this->parseLine($line));
        }
        if ($final) {
            array_push($events, ...$this->parseLine(trim($this->buffer)));
            $this->buffer = '';
            array_push($events, ...$this->splitText('', true));
        }

        return $events;
    }

    private function parseLine(string $line): array
    {
        if (! str_starts_with($line, 'data:')) {
            return [];
        }
        $json = trim(substr($line, 5));
        if ($json === '[DONE]') {
            $this->done = true;

            return [];
        }
        $data = json_decode($json, true);
        if (! is_array($data)) {
            throw new \RuntimeException('AI 返回的数据格式异常，请重新分析');
        }
        if (isset($data['error'])) {
            throw new \RuntimeException('AI 服务返回错误，请稍后重试');
        }
        $choice = $data['choices'][0] ?? [];
        $this->finishReason = $choice['finish_reason'] ?? $this->finishReason;
        $delta = $choice['delta'] ?? [];
        $events = [];
        if (! empty($choice['thinking']) && is_array($choice['thinking'])) {
            $events[] = ['thinking' => $choice['thinking']];
        }
        if (! empty($choice['grounding']['evidence']) && is_array($choice['grounding']['evidence'])) {
            $events[] = ['evidence' => $choice['grounding']['evidence']];
        }
        if (! empty($delta['reasoning_content'])) {
            $events[] = ['reasoning' => $delta['reasoning_content']];
        }
        if (! empty($delta['content'])) {
            array_push($events, ...$this->splitText($delta['content']));
        }

        return $events;
    }

    private function splitText(string $text, bool $final = false): array
    {
        $this->text .= $text;
        $events = [];
        while ($this->text !== '') {
            $tag = $this->thinking ? '</think>' : '<think>';
            $pos = strpos($this->text, $tag);
            if ($pos !== false) {
                if ($pos > 0) {
                    $events[] = [$this->thinking ? 'reasoning' : 'content' => substr($this->text, 0, $pos)];
                }
                $this->text = substr($this->text, $pos + strlen($tag));
                $this->thinking = ! $this->thinking;

                continue;
            }
            $keep = 0;
            if (! $final) {
                for ($i = 1; $i < strlen($tag); $i++) {
                    if (str_ends_with($this->text, substr($tag, 0, $i))) {
                        $keep = $i;
                    }
                }
            }
            $length = strlen($this->text) - $keep;
            if ($length > 0) {
                $events[] = [$this->thinking ? 'reasoning' : 'content' => substr($this->text, 0, $length)];
            }
            $this->text = substr($this->text, $length);
            break;
        }

        return $events;
    }
}
