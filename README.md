# paper-locks

**Semgrep rules for WordPress security checks that are there and do nothing.**

```php
public function check_permission( $request ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_REST_Response( array( 'error' => 'Not allowed' ), 401 );   // every visitor passes
	}
	return true;
}
```

This looks like a refusal. It is not one: WordPress refuses a REST request only when the permission callback returns `false`, `null` or a `WP_Error`. A response object counts as yes, and the route is open to everybody. That is [CVE-2026-115737](https://www.cve.org/CVERecord?id=CVE-2026-115737).

Reviewers and scanners mostly ask whether a check is there. These eight rules ask whether it does anything.

## Use

```sh
git clone https://gitlab.com/aa22396584/paper-locks.git
semgrep scan --metrics=off --config paper-locks/rules wp-content/plugins/your-plugin
```

Needs [Semgrep](https://semgrep.dev/docs/getting-started/) (tested with 1.190.0, the free one; no account). It reads your files and sends nothing.

## The eight locks

| Rule | What it finds | What a visitor sends |
| :--- | :--- | :--- |
| [rest-permission-returns-response](rules/rest-permission-returns-response.php) | A permission callback that refuses with `WP_REST_Response` | nothing |
| [nonce-only-checked-when-sent](rules/nonce-only-checked-when-sent.php) | `isset( $_POST['n'] ) && ! wp_verify_nonce( … )`: no nonce, no check | no nonce |
| [check-result-unused](rules/check-result-unused.php) | `check_ajax_referer( …, false );` or `current_user_can( … );` on a line of its own | no nonce |
| [is-admin-as-permission](rules/is-admin-as-permission.php) | `is_admin()` as a permission; it is true for everybody in `admin-ajax.php` | nothing |
| [refusal-without-exit](rules/refusal-without-exit.php) | A redirect after a failed check, and no `exit` | nothing |
| [hash-compared-loosely](rules/hash-compared-loosely.php) | `==` on a hash: `'0' == '0e215962'` is true | `hash=0` |
| [esc-sql-outside-quotes](rules/esc-sql-outside-quotes.php) | `esc_sql()` where the statement has no quotes | `id=0 OR 1=1` |
| [request-key-printed-raw](rules/request-key-printed-raw.php) | The value of a field is escaped, its name is not | a field named `"><b>` |

Each link shows the mistake and its repair side by side; the same files are the tests.

## See it for yourself

```sh
sh prove/prove.sh
```

In about half a minute it starts a real WordPress on your machine ([WordPress Playground](https://github.com/WordPress/wordpress-playground), needs Node.js 24; 20 worked too, with a warning), asks each lock as a visitor who is not signed in, and stops it again. It answers on 127.0.0.1 only:

```
RULE                               THE VISITOR SENDS          BROKEN    REPAIRED
rest-permission-returns-response   nothing                    open      refused
nonce-only-checked-when-sent       no nonce                   open      refused
check-result-unused                no nonce                   open      refused
is-admin-as-permission             nothing                    open      refused
refusal-without-exit               nothing                    open      refused
hash-compared-loosely              hash=0                     open      refused
esc-sql-outside-quotes             id=0 OR 1=1                open      refused
request-key-printed-raw            a field named "><b>        open      refused
```

## Does it find real ones?

Three published CVEs, each on a release that has it. All three are found, on the line at fault:

| CVE | Plugin, release | Rule |
| :--- | :--- | :--- |
| [CVE-2026-115737](https://www.cve.org/CVERecord?id=CVE-2026-115737) | Bigship REST API 1.0.10 | rest-permission-returns-response |
| [CVE-2026-136528](https://www.cve.org/CVERecord?id=CVE-2026-136528) | PagBank for WooCommerce 5.1.6 | hash-compared-loosely |
| [CVE-2026-152425](https://www.cve.org/CVERecord?id=CVE-2026-152425) | Login With Ajax 4.6.2 | request-key-printed-raw |

The repaired releases are quiet. The rules were written knowing these three, so this shows that they work, not how many they would miss.

## How much noise?

We ran them over 749 plugins from WordPress.org (140,311 PHP files, December 2026) and read every hit:

| Rule | Hits | in plugins | wrong |
| :--- | ---: | ---: | ---: |
| nonce-only-checked-when-sent | 37 | 15 | **4** |
| esc-sql-outside-quotes | 26 | 11 | 0 |
| hash-compared-loosely | 14 | 5 | 0 |
| check-result-unused | 6 | 4 | 0 |
| refusal-without-exit | 4 | 3 | 0 |
| is-admin-as-permission | 2 | 2 | 0 |
| rest-permission-returns-response | 0 | 0 | |
| request-key-printed-raw | 0 | 0 | |
| **all** | **89** | **38** | **4** |

711 of the 749 plugins got no hit at all.

The four wrong ones look at a nonce for another reason than to refuse the request. "Not wrong" means that the line is what the message says: this check does nothing. **It does not mean that the plugin can be attacked.** Often a second, working check stands beside it, the value comes from a fixed list, or the page only shows something. We did not test that, and we name no plugin here. We tuned the rules on the same 749 plugins, so expect a little more noise on yours. If a hit in somebody else's plugin turns out to be a real hole, [tell its author or a coordinator in private](https://developer.wordpress.org/plugins/wordpress-org/plugin-security/reporting-plugin-security-issues/), not in a public issue.

## What others say about the same examples

| | [WordPress Coding Standards](https://github.com/WordPress/WordPress-Coding-Standards) 3.4.1 | Semgrep's own PHP rules |
| :--- | :--- | :--- |
| Names the mistake | 1 of 8 (the raw field name) | 2 of 8 (the raw field name, one loose `md5`) |
| Asks for `===` instead of `==` | 1 more | |
| Says nothing about it | 6 | 6 |

Security sniffs of the coding standard and the `php` folder of [semgrep-rules](https://github.com/semgrep/semgrep-rules), December 2026, on the files in `rules/`. This is no contest: they look for missing checks and unsafe output, and you want them too. These rules begin where a check is already there.

## Limits

- One file at a time: a callback in another file than its route is not followed.
- `rest-permission-returns-response` and `refusal-without-exit` read text, not the syntax tree. Unusual formatting can hide a case.
- PHP and WordPress only.

## Take part

A rule needs the mistake, its repair, and a pair in `prove/`. Best is a public CVE as its reason, with the repair released. `sh check.sh` runs the tests, `sh prove/prove.sh` asks WordPress.

Issues and changes: [gitlab.com/aa22396584/paper-locks](https://gitlab.com/aa22396584/paper-locks). Written with the help of AI tools; every result above comes from a run.

MIT licence.
