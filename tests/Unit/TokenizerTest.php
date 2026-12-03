<?php

namespace Tests\Unit;

use App\Classification\Tokenizer;
use Tests\TestCase;

class TokenizerTest extends TestCase
{
    public function test_it_lowercases_drops_stop_words_numbers_and_short_words(): void
    {
        $tokens = (new Tokenizer)->tokens('The Invoice 12345 is WRONG, and I am so upset!');

        $this->assertSame(['invoice', 'wrong', 'upset'], $tokens);
    }

    public function test_plurals_fold_to_one_term_without_damaging_words_that_end_in_s(): void
    {
        $tokens = (new Tokenizer)->tokens('charges boxes policies address status');

        $this->assertSame(['charge', 'box', 'policy', 'address', 'status'], $tokens);
    }

    public function test_counts_keep_repeats(): void
    {
        $this->assertSame(['refund' => 2, 'late' => 1], (new Tokenizer)->counts('Refund refunds late'));
    }
}
