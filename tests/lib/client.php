<?php
/** عميل HTTP للاختبارات: جلسة بالكوكيز، رمز CSRF تلقائي، وتتبع التحويلات. */
declare(strict_types=1);

final class Client
{
    private string $jar;
    public string $last = '';
    public int $code = 0;
    public ?string $location = null;

    public function __construct(private string $base)
    {
        $this->jar = tempnam(sys_get_temp_dir(), 'jar');
    }

    public function get(string $path, int $expect = 200): string
    {
        return $this->req('GET', $path, null, $expect);
    }

    public function post(string $path, array $data, int $expect = 302): string
    {
        $data['_token'] ??= $this->token();
        return $this->req('POST', $path, $data, $expect);
    }

    /** رفع ملف (multipart) */
    public function upload(string $path, array $data, string $field, string $file, string $name, int $expect = 302): string
    {
        $data['_token'] ??= $this->token();
        $data[$field] = new CURLFile($file, 'application/octet-stream', $name);
        return $this->req('POST', $path, $data, $expect, [], true);
    }

    /** POST يطلب JSON (كما يفعل JavaScript) */
    public function postJson(string $path, array $data, int $expect = 200): array
    {
        $data['_token'] ??= $this->token();
        return json_decode($this->req('POST', $path, $data, $expect, ['Accept: application/json', 'X-Requested-With: XMLHttpRequest']), true) ?? [];
    }

    public function token(): string
    {
        if (!preg_match('/name="_token" value="([a-f0-9]{64})"/', $this->last, $m)
            && !preg_match('/data-csrf="([a-f0-9]{64})"/', $this->last, $m)) {
            // صفحات الطباعة بلا رمز: نجلبه من صفحة الدخول (زائر) أو صفحة الحساب (مستخدم مسجل)
            $this->req('GET', '/login', null, 0);
            if ($this->code === 302) {
                $this->get('/profile');
            }
            preg_match('/name="_token" value="([a-f0-9]{64})"/', $this->last, $m) || preg_match('/data-csrf="([a-f0-9]{64})"/', $this->last, $m);
        }
        return $m[1] ?? '';
    }

    private function req(string $method, string $path, ?array $data, int $expect, array $headers = [], bool $multipart = false): string
    {
        $ch = curl_init($this->base . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEJAR => $this->jar,
            CURLOPT_COOKIEFILE => $this->jar, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 30,
        ]);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $multipart ? $data : http_build_query($data ?? []));
        }
        if ($headers) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }
        if ($this->ua !== null) {
            curl_setopt($ch, CURLOPT_USERAGENT, $this->ua);
        }
        $raw = (string) curl_exec($ch);
        $this->code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $hs = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $headers = substr($raw, 0, $hs);
        $body = substr($raw, $hs);
        $this->location = preg_match('/^Location:\s*(.+)$/mi', $headers, $m) ? trim($m[1]) : null;
        if ($expect !== 0 && $this->code !== $expect) {
            $snippet = preg_replace('/\s+/', ' ', strip_tags(substr($body, 0, 3000)));
            throw new RuntimeException("$method $path => {$this->code} (expected $expect) " . ($this->location ?? '') . "\n" . mb_substr($snippet, 0, 900));
        }
        if ($this->code === 200 && str_contains($headers, 'text/html')) {
            $this->last = $body;
        }
        if (preg_match('/<pre dir="ltr">(.{0,600})/s', $body, $m)) {
            throw new RuntimeException("$method $path rendered an exception: " . html_entity_decode(strip_tags($m[1])));
        }
        return $body;
    }

    /** قيمة كعكة من جرّة العميل (null إن غابت) */
    public function cookie(string $name): ?string
    {
        foreach (file($this->jar) ?: [] as $line) {
            $f = explode("\t", rtrim($line, "\r\n"));
            if (count($f) === 7 && $f[5] === $name) {
                return $f[6];
            }
        }
        return null;
    }

    /** حذف كعكة (محاكاة إغلاق المتصفح لكعكة الجلسة، أو مسح الكعكات) */
    public function dropCookie(string $name): void
    {
        $out = array_filter(file($this->jar) ?: [], static function ($line) use ($name) {
            $f = explode("\t", rtrim($line, "\r\n"));
            return !(count($f) === 7 && $f[5] === $name);
        });
        file_put_contents($this->jar, implode('', $out));
    }

    /** تغيير ترويسة User-Agent (لمحاكاة جهاز آخر) */
    public ?string $ua = null;

    /** نص رسائل الفلاش في الصفحة التالية */
    public function follow(): string
    {
        if (!$this->location) {
            return '';
        }
        $p = parse_url($this->location);
        $this->get(($p['path'] ?? '/') . (isset($p['query']) ? '?' . $p['query'] : ''));
        preg_match_all('/<div class="alert alert-(\w+)[^"]*flash[^"]*"[^>]*>(.*?)<button/s', $this->last, $m, PREG_SET_ORDER);
        return implode(' | ', array_map(static fn($x) => $x[1] . ': ' . trim(strip_tags($x[2])), $m));
    }
}
