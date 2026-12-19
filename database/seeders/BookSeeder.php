<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Book;
use App\Models\Category;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        $books = [
            ['title' => 'Noli Me Tangere', 'author' => 'Jose Rizal', 'year' => 1887, 'category' => 'Filipiniana'],
            ['title' => 'Florante at Laura', 'author' => 'Francisco Balagtas', 'year' => 1838, 'category' => 'Poetry'],
            ['title' => 'El Filibusterismo', 'author' => 'Jose Rizal', 'year' => 1891, 'category' => 'Filipiniana'],
            ['title' => 'Banaag at Sikat', 'author' => 'Lope K. Santos', 'year' => 1906, 'category' => 'Filipiniana'],
            ['title' => 'Mga Ibong Mandaragit', 'author' => 'Amado V. Hernandez', 'year' => 1969, 'category' => 'Historical Fiction'],

            ['title' => 'The Little Prince', 'author' => 'Antoine de Saint-Exupery', 'year' => 1943, 'category' => 'Classics'],
            ['title' => 'Pride and Prejudice', 'author' => 'Jane Austen', 'year' => 1813, 'category' => 'Romance'],
            ['title' => '1984', 'author' => 'George Orwell', 'year' => 1949, 'category' => 'Dystopian'],
            ['title' => 'To Kill a Mockingbird', 'author' => 'Harper Lee', 'year' => 1960, 'category' => 'Drama'],
            ['title' => 'Harry Potter and the Philosophers Stone', 'author' => 'J. K. Rowling', 'year' => 1997, 'category' => 'Fantasy'],
            ['title' => 'The Great Gatsby', 'author' => 'F. Scott Fitzgerald', 'year' => 1925, 'category' => 'Literary Fiction'],
            ['title' => 'The Alchemist', 'author' => 'Paulo Coelho', 'year' => 1988, 'category' => 'Adventure'],
            ['title' => 'The Hobbit', 'author' => 'J. R. R. Tolkien', 'year' => 1937, 'category' => 'Fantasy'],
            ['title' => 'Animal Farm', 'author' => 'George Orwell', 'year' => 1945, 'category' => 'Political Fiction'],
            ['title' => 'Jane Eyre', 'author' => 'Charlotte Bronte', 'year' => 1847, 'category' => 'Romance'],
            ['title' => 'Little Women', 'author' => 'Louisa May Alcott', 'year' => 1868, 'category' => 'Classics'],
            ['title' => 'The Catcher in the Rye', 'author' => 'J. D. Salinger', 'year' => 1951, 'category' => 'Young Adult'],
            ['title' => 'The Book Thief', 'author' => 'Markus Zusak', 'year' => 2005, 'category' => 'Historical Fiction'],
            ['title' => 'The Giver', 'author' => 'Lois Lowry', 'year' => 1993, 'category' => 'Dystopian'],
            ['title' => 'Around the World in Eighty Days', 'author' => 'Jules Verne', 'year' => 1873, 'category' => 'Science Fiction'],
        ];

        foreach ($books as $bookData) {
            $category = Category::firstOrCreate([
                'name' => $bookData['category'],
            ]);

            $book = Book::firstOrCreate(
                ['title' => $bookData['title']],
                [
                    'author' => $bookData['author'],
                    'year' => $bookData['year'],
                    'category_id' => $category->id,
                ]
            );

            if (is_null($book->category_id)) {
                $book->update([
                    'category_id' => $category->id,
                ]);
            }
        }
    }
}
