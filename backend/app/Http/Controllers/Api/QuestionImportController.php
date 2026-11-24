<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

class QuestionImportController extends Controller
{
    public function import(Request $request)
    {
        abort_unless(
            $request->user()?->role === 'admin',
            403,
            'Admin access required.'
        );

        $request->validate([
            'file' => 'required|file|extensions:xlsx,csv|max:10240',
        ]);

        try {
            $spreadsheet = IOFactory::load(
                $request->file('file')->getRealPath()
            );

            $rows = $spreadsheet->getActiveSheet()->toArray(
                null,
                true,
                true,
                false
            );
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to read this file. Please use the provided Excel or CSV template.'
            ], 422);
        }

        if (count($rows) < 2) {
            return response()->json([
                'success' => false,
                'message' => 'The file contains no questions.'
            ], 422);
        }

        $imported = 0;
        $errors = [];

        foreach (array_slice($rows, 1, 500, true) as $index => $row) {

            // Skip completely empty rows
            if (empty(array_filter($row, fn ($value) => trim((string) $value) !== ''))) {
                continue;
            }

            $categoryId = trim((string) ($row[0] ?? ''));
            $questionText = trim((string) ($row[1] ?? ''));
            $options = [
                'A' => trim((string) ($row[2] ?? '')),
                'B' => trim((string) ($row[3] ?? '')),
                'C' => trim((string) ($row[4] ?? '')),
                'D' => trim((string) ($row[5] ?? '')),
            ];

            $correct = strtoupper(trim((string) ($row[6] ?? '')));
            $explanation = trim((string) ($row[7] ?? ''));
            $difficulty = strtolower(trim((string) ($row[8] ?? 'medium')));

            $rowNumber = $index + 1;

            if (
                !ctype_digit($categoryId) ||
                !DB::table('categories')->where('id', $categoryId)->exists()
            ) {
                $errors[] = "Row {$rowNumber}: Invalid category ID.";
                continue;
            }

            if ($questionText === '') {
                $errors[] = "Row {$rowNumber}: Question text is required.";
                continue;
            }

            if (in_array('', $options, true)) {
                $errors[] = "Row {$rowNumber}: All four options are required.";
                continue;
            }

            if (!array_key_exists($correct, $options)) {
                $errors[] = "Row {$rowNumber}: Correct option must be A, B, C or D.";
                continue;
            }

            if (!in_array($difficulty, ['easy', 'medium', 'hard'])) {
                $errors[] = "Row {$rowNumber}: Invalid difficulty.";
                continue;
            }

            try {
                DB::transaction(function () use (
                    $categoryId,
                    $questionText,
                    $options,
                    $correct,
                    $explanation,
                    $difficulty
                ) {
                    $question = Question::create([
                        'category_id' => $categoryId,
                        'question_text' => $questionText,
                        'explanation' => $explanation ?: null,
                        'difficulty' => $difficulty,
                        'is_active' => true,
                    ]);

                    foreach ($options as $letter => $optionText) {
                        $question->options()->create([
                            'option_text' => $optionText,
                            'is_correct' => $letter === $correct,
                            'position' => ord($letter) - 64,
                        ]);
                    }
                });

                $imported++;

            } catch (\Throwable $e) {
                $errors[] = "Row {$rowNumber}: Could not import question.";
            }
        }

        return response()->json([
            'success' => count($errors) === 0,
            'message' => "{$imported} questions imported successfully.",
            'imported_count' => $imported,
            'errors' => $errors,
        ]);
    }
}
