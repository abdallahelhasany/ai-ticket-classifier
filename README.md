# AI Ticket Classifier

Incoming support tickets are classified automatically into a **category**, a **priority** and an **owning team**, each with a confidence score. Low confidence means the ticket is marked *needs review* instead of being routed. Agents correct the three fields, and every correction changes how future tickets are classified. The learning is visible: an accuracy page shows accuracy against corrections over time, corrections per category and the top learned terms.

Built by Abdallah Elhasany | عبدالله الحسني. Laravel 13, PHP 8.3, sqlite for the demo (migrations are MySQL-compatible), built Tailwind stylesheet (no CDN).

![Ticket with explanation](docs/screenshots/03-classified-with-explanation.png)
![Needs review](docs/screenshots/05-needs-review-ticket.png)
![Learning page](docs/screenshots/07-learning.png)

## Which classifier does the demo use?

There is a `Classifier` interface (`App\Classification\Classifier`) with two implementations. `CLASSIFIER_DRIVER` selects one.

| Driver | What it is | Used in the demo |
|---|---|---|
| `local` (default) | A deterministic multinomial naive-Bayes scorer over term counts. The weights live in the database (`term_weights`, `label_stats`), start from a seed corpus of 60 labelled tickets (`database/data/training_corpus.php`) and are updated when a human corrects a ticket. | **Yes** |
| `http` | A real adapter for any OpenAI-compatible `/chat/completions` endpoint. Configured only through `CLASSIFIER_HTTP_*` environment variables. | **No.** It is never called in the demo and is tested only against a faked HTTP client. |

The local classifier is **not a language model**. It only knows the words it was seeded or corrected with, English only, with simple plural folding. It is useful because it is fast, free, explainable and learns from corrections. It is not magic: with a 60-ticket seed it is noticeably weaker on priority than on category, and the demo data shows exactly that.

To switch to the HTTP classifier:

```
CLASSIFIER_DRIVER=http
CLASSIFIER_HTTP_BASE_URL=https://api.openai.com/v1
CLASSIFIER_HTTP_API_KEY=...
CLASSIFIER_HTTP_MODEL=gpt-4o-mini
```

The adapter asks for a JSON object with a label and confidence per field, rejects any label that is not a real category, priority or team, clamps confidence to 0..1 and raises an error on failure (the ticket is not stored, a bulk row is reported as failed). It does not silently fall back to the local model. Corrections are still recorded as training signal when the HTTP driver is active, but they only change the local model's weights, not the remote model.

## How the local model scores

```
score(label)  = log P(label) + temper * sum over known terms of n_t * log P(term | label)
P(term|label) = (count + a) / (tokens(label) + a * |V|),  a = 0.1
temper        = 1 / sqrt(known term occurrences)
confidence    = softmax(score) of the winning label, always within 0..1
```

Plain naive Bayes is over-confident on longer text because it treats every word as independent evidence. The temper keeps the posterior honest without changing which label wins. Each of the three fields (category, priority, team) has its own model. The explanation for a field lists the words that pushed the winner ahead of the runner-up, and marks words whose weight came from a correction.

A ticket needs review when a model-decided field is below its threshold (`config/classifier.php`: category 60%, priority 45%, team 60%). Fields decided by a rule are always confident.

## Learning from corrections

On review, an agent confirms or changes category, priority and team. For every changed field, each distinct term of the ticket gains `learning.weight` (3) for the label the agent chose.

- Idempotent: the correction stores the terms it applied. Saving the same decision twice changes nothing.
- Reversible: changing a correction removes exactly what the old one added, then applies the new one. Setting a field back to the original prediction deletes the correction and its learning.
- The original prediction is kept on the ticket (`predicted_*`), so accuracy is always measured against what the classifier actually said.

A reviewed ticket counts as correct when none of its three fields was corrected. The Learning page shows overall and per-field accuracy, a daily and cumulative accuracy chart, corrections per category (corrected to / corrected from), the top learned terms per category and the latest corrections.

## Rules layer

Rules run after the classifier and always win. A rule is a keyword (whole word, case-insensitive, with plural and common endings, so `refund` matches `refunds` and `refunded` but not `prefund`) or a regular expression, and forces any of category, priority and team. For each field the first matching rule by position decides. Only admins manage rules. Rules also override the HTTP classifier.

## Other features

- Bulk classification of pasted text (one ticket per line) or a CSV (header with `subject`, `body`, `requester`, or a headerless first column). Up to 500 per run, bad rows reported with line numbers.
- Per-ticket explanation page.
- Roles: `admin` (everything, rules), `agent` (classify, review), `viewer` (read only), enforced by policies.
- Themed 403, 404, 419, 429, 500 and 503 pages.

## Run it

```
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

`php artisan migrate --seed` loads categories, teams, the seed model, three demo accounts (`admin@example.test`, `agent@example.test`, `viewer@example.test`, password `password`, local demo only), two demo rules, a 14-day review history and four fresh tickets. The history is generated by classifying each ticket with the model as it was that day and then applying an agent's answer, so the accuracy chart is real.

`php artisan classifier:seed` rebuilds the model from the seed corpus. It refuses to run if corrections exist unless `--force`, because a rebuild discards what they taught.

## Tests

```
php artisan test
```

75 tests cover: the tokenizer, scoring and confidence bounds, a billing ticket landing in Billing with high confidence, ambiguous text marked needs review and not routed, explanations that only name terms present in the ticket, rules beating the model (position order, inactive rules, regex, word boundaries, hit counts), a correction changing how a similar ticket is classified, idempotent and reversible corrections, accuracy maths, per-category corrections, bulk paste and CSV (header, BOM, skipped rows, limits, per-row failures), the HTTP classifier against a faked HTTP client (request shape, clamping, unknown label, bad JSON, HTTP error, missing key makes no request), role policies, validation and the themed 404.

## Honest limits

- The local model is a word-weight scorer, English only, and priority is its weakest field.
- Demo accuracy is modest on purpose: the seed corpus is 60 tickets and the demo history includes mistakes the model genuinely makes.
- Learned terms include some generic words ("page", "cannot") because every distinct word of a corrected ticket gains weight. There is no stop-list tuning per domain.
- The HTTP adapter has not been run against a live endpoint.
