<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Genre;
use App\Models\User;
use Illuminate\Database\Seeder;

class BookSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. 登録者（山田太郎）を取得【応用】でランダム割当に変更
        $users = User::all();
        if ($users->isEmpty()) {
            throw new \RuntimeException('先にUserSeederを実行してください。');
        }

        // 2. 11件の書籍データを配列で定義
        $books = [
            [
                'title' => '吾輩は猫である',
                'author' => '夏目漱石',
                'isbn' => '9784101010014',
                'publication_date' => '1905-01-01',
                'description' => '中学教師・苦沙弥先生の家に飼われている猫の視点から人間社会を風刺した夏目漱石の代表作。',
                'genres' => ['小説'],
            ],
            [
                'title' => '人を動かす',
                'author' => 'D・カーネギー',
                'isbn' => '9784422100524',
                'publication_date' => '1936-10-01',
                'description' => 'あらゆる人間関係を円滑にし、人の心を動かすための普遍的な原則を説いた自己啓発の名著。',
                'genres' => ['ビジネス', '自己啓発'],
            ],
            [
                'title' => 'リーダブルコード',
                'author' => 'Dustin Boswell',
                'isbn' => '9784873115658',
                'publication_date' => '2012-06-23',
                'description' => 'より良いコードを書くためのシンプルで実践的なテクニックを解説したエンジニア必読書。',
                'genres' => ['技術書'],
            ],
            [
                'title' => '7つの習慣',
                'author' => 'スティーブン・R・コヴィー',
                'isbn' => '9784863940246',
                'publication_date' => '2013-08-30',
                'description' => '人格主義に基づき、真の成功と充実した人生を手に入れるための7つの習慣を体系化した一冊。',
                'genres' => ['ビジネス', '自己啓発'],
            ],
            [
                'title' => '坊っちゃん',
                'author' => '夏目漱石',
                'isbn' => '9784101010021',
                'publication_date' => '1906-04-01',
                'description' => '無鉄砲だが正義感の強い青年教師が、赴任先の旧制中学校で騒動を巻き起こす痛快小説。',
                'genres' => ['小説'],
            ],
            [
                'title' => 'サピエンス全史',
                'author' => 'ユヴァル・ノア・ハラリ',
                'isbn' => '9784309226712',
                'publication_date' => '2016-09-08',
                'description' => 'ホモ・サピエンスがいかにして地球の支配者となったのかを壮大なスケールで描く人類史。',
                'genres' => ['歴史', '科学'],
            ],
            [
                'title' => 'Clean Code',
                'author' => 'Robert C. Martin',
                'isbn' => '9784048930598',
                'publication_date' => '2017-12-18',
                'description' => '保守性の高いクリーンなコードを書くための原則やパターン、リファクタリング手法を詳説。',
                'genres' => ['技術書'],
            ],
            [
                'title' => '嫌われる勇気',
                'author' => '岸見一郎・古賀史健',
                'isbn' => '9784478025819',
                'publication_date' => '2013-12-13',
                'description' => 'アドラー心理学の教えを、哲学者と青年の対話形式でわかりやすく解き明かしたベストセラー。',
                'genres' => ['自己啓発'],
            ],
            [
                'title' => '火花',
                'author' => '又吉直樹',
                'isbn' => '9784163902302',
                'publication_date' => '2015-03-11',
                'description' => '売れない芸人と天才肌の先輩芸人の交流と葛藤を描いた、第153回芥川賞受賞作。',
                'genres' => ['小説'],
            ],
            [
                'title' => 'FACTFULNESS',
                'author' => 'ハンス・ロスリング',
                'isbn' => '9784822289607',
                'publication_date' => '2019-01-11',
                'description' => '思い込みを乗り越え、データと事実に基づいて世界を正しく見るための10の本能を解説。',
                'genres' => ['ビジネス', '科学'],
            ],
            [
                'title' => 'コンテナ物語',
                'author' => 'マルク・レビンソン',
                'isbn' => '9784822251468',
                'publication_date' => '2007-01-18',
                'description' => '1つの鉄の箱が世界の物流と経済の仕組みを劇的に変えた歴史を追うノンフィクション。',
                'genres' => ['ビジネス', '歴史'],
            ],
        ];

        // 3. ループで書籍登録とジャンル紐づけを実行【応用で】first()->random()に変更
        foreach ($books as $index => $bookData) {
            $number = $index + 1; // 1〜11の番号を生成

            $book = Book::firstOrCreate(
                ['isbn' => $bookData['isbn']],
                [
                    'user_id' => $users->first()->id,
                    'title' => $bookData['title'],
                    'author' => $bookData['author'],
                    'publication_date' => $bookData['publication_date'],
                    'description' => $bookData['description'],
                    'image_url' => "https://placehold.co/200x300/e2e8f0/475569?text={$number}",
                ]
            );

            // 4. ジャンル名からIDの配列を取得し、中間テーブルを同期
            $genreIds = Genre::whereIn('name', $bookData['genres'])->pluck('id');
            $book->genres()->sync($genreIds);

        }
    }
}
