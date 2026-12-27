<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

class GoogleBooksService
{
    private const API_URL = 'https://googleapis.com';

    /**
     * ISBN-13 を指定して Google Books API から書籍情報を取得する
     *
     * @return array{title: string, author: string, description: string, image_url: string, published_date: string}|null
     *
     * @throws \RuntimeException API通信エラー時
     */
    public function fetchByIsbn(string $isbn): ?array
    {
        try {
            $response = Http::timeout(5)->get(self::API_URL, [
                'q' => "isbn:{$isbn}",
            ]);
        } catch (Throwable $e) {
            throw new \RuntimeException('API通信エラーが発生しました。', 500, $e);
        }

        if ($response->status() === 429) {
            throw new \RuntimeException('Google Books API のクォータを超過しました。', 429);
        }

        if ($response->failed()) {
            throw new \RuntimeException('API通信エラーが発生しました。', 500);
        }

        $data = $response->json();

        if (empty($data['items'][0]['volumeInfo'])) {
            return null;
        }

        $info = $data['items'][0]['volumeInfo'];

        $authors = isset($info['authors']) && is_array($info['authors'])
            ? implode(', ', $info['authors'])
            : '';

        $imageUrl = $info['imageLinks']['thumbnail'] ?? '';
        if ($imageUrl !== '') {
            $imageUrl = str_replace('http://', 'https://', $imageUrl);
        }

        return [
            'title' => (string) ($info['title'] ?? ''),
            'author' => $authors,
            'description' => (string) ($info['description'] ?? ''),
            'image_url' => $imageUrl,
            'published_date' => (string) ($info['publishedDate'] ?? ''),
        ];
    }
}
