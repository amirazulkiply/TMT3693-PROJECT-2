<?php
declare(strict_types=1);

/**
 * HTTP integration checks for an isolated, freshly seeded local store.
 * Creates test accounts, a product, an upload and simulated orders. Use a disposable DB.
 */
if (PHP_SAPI !== 'cli' || ($argv[2] ?? '') !== '--disposable'
    || !preg_match('~^http://(?:localhost|127\.0\.0\.1):\d+$~D', $argv[1] ?? '')) {
    exit("Usage: php tests/run_store_tests.php http://127.0.0.1:8000 --disposable\n");
}

const CART = '/api/cart/update';
$base = $argv[1];
$passed = 0;
function verify(bool $ok, string $label): void
{
    global $passed;
    if (!$ok) {
        throw new RuntimeException("Failed: $label");
    }
    echo 'PASS ' . ++$passed . "  $label\n";
}

final class Browser
{
    private CurlHandle $client;
    private string $token = '';

    public function __construct()
    {
        $this->client = curl_init();
        curl_setopt_array($this->client, [
            CURLOPT_COOKIEFILE => '', CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10,
        ]);
    }

    public function request(string $path, int $status = 200, array|string|null $data = null, bool $json = false): string
    {
        global $base;
        $headers = $json ? ['Accept: application/json'] : [];
        if ($data !== null) {
            if (is_array($data)) {
                $data += ['csrf_token' => $this->token];
            } else {
                $headers[] = 'Content-Type: application/json';
                $headers[] = 'X-CSRF-Token: ' . $this->token;
            }
            curl_setopt($this->client, CURLOPT_POSTFIELDS, $data);
        } else {
            curl_setopt($this->client, CURLOPT_HTTPGET, true);
        }
        curl_setopt($this->client, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($this->client, CURLOPT_URL, $base . $path);
        $body = curl_exec($this->client);
        $code = curl_getinfo($this->client, CURLINFO_RESPONSE_CODE);
        if ($code !== $status || $body === false) {
            throw new RuntimeException("$path returned HTTP $code, expected $status");
        }
        if (preg_match('/name="csrf-token" content="([a-f0-9]+)"/', $body, $match)) {
            $this->token = $match[1];
        }
        return $code === 302 ? curl_getinfo($this->client, CURLINFO_REDIRECT_URL) : $body;
    }

    public function api(string $path, array|string|null $data = null, int $status = 200): array
    {
        return json_decode($this->request($path, $status, $data, true), true, flags: JSON_THROW_ON_ERROR);
    }
}

$guest = new Browser();
$admin = new Browser();
$other = new Browser();
$label = 'Store test ' . bin2hex(random_bytes(5));
$home = $guest->request('/');
verify(preg_match('~src="((?:/public)?/assets/js/cart\.js\?v=\d+)"~', $home, $match) === 1
    && str_contains($guest->request($match[1]), 'data-cart-toast'), 'Store loads the deployed cart script');
$guest->api('/api/analytics', null, 401);
$guest->request('/admin/products/save', 302, []);
$guest->api(CART, ['action' => 'add', 'product_id' => 1, 'csrf_token' => 'invalid'], 403);
verify(true, 'Guest access and CSRF checks');

$images = [];
for ($page = 1; $page <= 3; $page++) {
    $html = $guest->request('/products?page=' . $page);
    preg_match_all('~<img src="((?:/public)?/assets/img/product-\d+\.webp\?v=\d+)"~', $html, $matches);
    $images = array_merge($images, $matches[1]);
}
verify(count(array_unique($images)) === 20, 'All three pages contain the twenty seed images');
foreach ($images as $image) {
    $info = getimagesizefromstring($guest->request($image));
    verify(($info['mime'] ?? '') === 'image/webp', basename($image));
}
verify(str_contains($guest->request('/products?q=Pua&cat=1&tag=1&min=180&max=200'), 'Table Runner'), 'Combined filters');
$guest->request('/product?id=99999999', 404);

$admin->request('/login');
$admin->request('/login', 302, ['email' => 'admin@krafborneo.test', 'password' => 'Kraf@Admin2026']);
$admin->request('/admin');
$admin->request('/admin/analytics');
$initial = $admin->api('/api/analytics?period=all&category_id=1')['dashboard']['summary'];
$admin->api('/api/analytics?period=bad', null, 400);
$admin->api('/api/analytics?category_id=-1', null, 400);
verify(true, 'Admin dashboard and analytics filters');
$product = [
    'product_name' => $label, 'category_id' => 1, 'description' => 'A handmade test craft for the shop.',
    'price_rm' => '29.00', 'stock_qty' => 11, 'is_available' => 'on',
];
$admin->request('/admin/products/save', 302, $product + ['product_image' => new CURLFile(__FILE__, 'image/jpeg', 'invalid.jpg')]);
verify(str_contains($admin->request('/admin/products'), 'Allowed formats: JPG, PNG, or WebP only.'), 'Invalid image upload is rejected');
$admin->request('/admin/products/save', 302, $product + [
    'product_image' => new CURLFile(dirname(__DIR__) . '/public/assets/img/product-01.webp', 'image/webp'),
]);
$html = $guest->request('/products?q=' . urlencode($label));
verify(preg_match('~href="/product\?id=(\d+)"~', $html, $match) === 1, 'Created product appears in search');
$id = (int) $match[1];
verify(preg_match('~src="((?:/public)?/assets/uploads/products/kraf-\w+\.webp\?v=\d+)"~', $html, $match) === 1, 'Upload path in catalogue');
$photo = $match[1];
verify(getimagesizefromstring($guest->request($photo))['mime'] === 'image/webp', 'Uploaded WebP is served');
$edit = ['product_id' => $id, 'price_rm' => '30.00', 'stock_qty' => 12] + $product;
$admin->request('/admin/products/save', 302, $edit);
verify(str_contains($admin->request('/admin/products'), 'audit reason is required'), 'Price and stock edits need a reason');
$admin->request('/admin/products/save', 302, $edit + ['audit_reason' => 'Test stock adjustment']);
verify(str_contains($admin->request('/admin/audit-logs?action=PRICE_CHANGE'), 'Test stock adjustment'), 'Audit reason saved');
$detail = $guest->request('/product?id=' . $id);
verify(str_contains($detail, $photo) && str_contains($detail, 'RM 30.00'), 'Edit retains the previous image');
foreach (['PRODUCT_CREATE', 'STOCK_CHANGE', 'PRICE_CHANGE'] as $type) {
    verify(str_contains($admin->request('/admin/audit-logs?action=' . $type), ">$type</span>"), 'Audit ' . $type);
}

$add = ['action' => 'add', 'product_id' => $id];
$guest->api(CART, '{', 400);
$guest->api(CART, $add + ['quantity' => 0], 400);
$guest->api(CART, $add + ['quantity' => 11], 422);
$guest->api(CART, $add + ['quantity' => 13], 422);
$result = $guest->api(CART, json_encode($add + ['quantity' => 2]));
verify($result['item_count'] === 2 && $result['subtotal_rm'] === '60.00', 'JSON add with a quantity');
$line = ['cart_item_id' => $result['items'][0]['cart_item_id']];
$result = $guest->api(CART, $add);
verify(count($result['items']) === 1 && $result['item_count'] === 3, 'Repeated add combines quantities');
$other->request('/');
$other->api(CART, $line + ['action' => 'remove'], 422);
$other->api(CART, $line + ['action' => 'quantity', 'quantity' => 5], 422);
verify(true, 'Second session cannot edit another bag');
$result = $guest->api(CART, $line + ['action' => 'quantity', 'quantity' => 10]);
verify($result['subtotal_rm'] === '300.00', 'Quantity edit and subtotal');
$guest->api(CART, $add, 422);
verify($guest->api(CART, $line + ['action' => 'remove'])['item_count'] === 0, 'Remove last item');
verify($guest->request(CART, 302, $add + ['quantity' => 4]) === $base . '/cart', 'Form fallback without JavaScript');
verify(str_contains($guest->request('/cart'), $photo), 'Cart uses uploaded image');
$guest->request('/checkout', 302);
$guest->request('/login');
$login = ['email' => 'test.' . bin2hex(random_bytes(6)) . '@example.com', 'password' => 'Kraf@Sarawak2026'];
$address = ['postcode' => '94300', 'city' => 'Kota Samarahan', 'state' => 'Sarawak'];
$registration = $login + $address + [
    'full_name' => 'Siti Aminah', 'contact_no' => '0128765432', 'address' => 'Lot 20 Jalan Test',
    'password_confirm' => $login['password'],
];
verify($guest->request('/register', 302, $registration) === $base . '/checkout', 'Registration resumes guest checkout');
verify(str_contains($guest->request('/checkout'), $label), 'Registration transfers guest bag');
$guest->request('/logout', 302, []);
$guest->request('/');
$guest->api(CART, $add + ['quantity' => 2]);
$guest->request('/checkout', 302);
verify($guest->api('/login', $login)['redirect'] === '/checkout', 'Sign-in resumes guest checkout');
$html = $guest->request('/checkout');
verify(str_contains($html, 'RM 188.00') && str_contains($html, 'class="bag-count">6<'), 'Saved plus guest bag with Sarawak shipping');
$guest->api('/api/analytics', null, 403);
$guest->request('/admin/products/save', 403, $product);
$checkout = $address + ['delivery_address' => 'Lot 20 Jalan Test', 'payment_method' => 'Dummy Card'];
$guest->api('/checkout', ['postcode' => '12'] + $checkout, 422);
$guest->api('/checkout', ['payment_method' => 'invalid'] + $checkout, 422);
$order = $guest->api('/checkout', $checkout, 201);
verify($order['total_rm'] == 188, 'Simulated checkout charges the displayed total');
$guest->api('/checkout', $checkout, 409);
$receipt = $guest->request($order['receipt_url']);
verify(str_contains($receipt, $label) && str_contains($receipt, 'class="bag-count">0<'), 'Receipt and cleared bag');
verify(str_contains($guest->request('/member/orders'), '6 item(s)'), 'Order history counts units');
$other->request('/register', 302, ['email' => 'other.' . $login['email']] + $registration);
$other->request($order['receipt_url'], 403);
verify(str_contains($guest->request('/product?id=' . $id), '6 units available'), 'Partial sale preserves availability');
$guest->api(CART, $add + ['quantity' => 6]);
$second = $guest->api('/checkout', $checkout, 201);
$guest->request('/product?id=' . $id, 404);
$guest->api(CART, $add, 422);
verify(true, 'Sellout prevents subsequent purchases');
$change = ['order_id' => $second['order_id'], 'new_status' => 'Failed', 'reason' => 'Simulated failure'];
$admin->request('/admin/orders/status', 302, $change);
$admin->request('/admin/orders/status', 302, $change);
verify(str_contains($guest->request('/product?id=' . $id), '6 units available'), 'Failed payment restores stock once');
$change = ['order_id' => $order['order_id'], 'reason' => 'Test order'];
foreach (['Confirmed', 'Processing', 'Completed'] as $status) {
    $admin->request('/admin/orders/status', 302, $change + ['new_status' => $status]);
    verify(str_contains($guest->request($order['receipt_url']), 'is now ' . $status), $status . ' receipt notification');
}
$guest->api(CART, $add);
$third = $guest->api('/checkout', ['postcode' => '50000'] + $checkout, 201);
verify($third['total_rm'] == 55, 'Peninsular shipping uses the edited postcode');
$admin->request('/admin/orders/status', 302, ['order_id' => $third['order_id'], 'new_status' => 'Cancelled', 'reason' => 'Test cancellation']);
verify(str_contains($guest->request('/product?id=' . $id), '6 units available'), 'Cancellation returns stock');
$final = $admin->api('/api/analytics?period=all&category_id=1')['dashboard'];
verify($final['summary']['sales'] - $initial['sales'] == 180 && $final['summary']['orders'] === $initial['orders'] + 1,
    'Analytics includes paid merchandise and excludes shipping and failed payments');
verify(count($final['charts']) === 3, 'All three report series');
$guest->api(CART, $add);
verify($guest->request('/checkout', 302, $checkout) === $base . '/member/orders', 'Simulated payment goes to My Orders');
verify(str_contains($guest->request('/member/orders'), 'You can track it below.'), 'My Orders confirms the new order');
echo "$passed store checks passed.\n";
