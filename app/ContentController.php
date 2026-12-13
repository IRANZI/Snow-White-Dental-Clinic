<?php
/**
 * Website content in one place: clinic details, tagline, hero/about images, mission, vision,
 * values, "why choose us", social links, and the clinic photo gallery.
 */
class ContentController extends Controller
{
    const TEXT_KEYS = [
        'clinic_name', 'tagline', 'address', 'phone', 'whatsapp', 'email', 'hours_text', 'latitude', 'longitude', 'map_link',
        'hero_title', 'hero_text', 'about_title', 'about_text', 'mission', 'vision', 'values', 'why_choose_us',
        'facebook', 'instagram', 'x', 'youtube', 'tiktok',
    ];

    public function index()
    {
        $this->authorize('content');
        $settings = [];
        foreach (DB::all('SELECT * FROM tbl_settings') as $r) {
            $settings[$r['setting_key']] = $r['setting_value'];
        }
        $this->view('content/index', [
            'title' => 'Website Content', 's' => $settings,
            'gallery' => DB::all('SELECT * FROM tbl_gallery ORDER BY display_order, gallery_id'),
        ]);
    }

    public function save()
    {
        $this->authorize('content');
        $this->requirePost();
        $errors = [];
        if (input('email') !== '' && !filter_var(input('email'), FILTER_VALIDATE_EMAIL)) $errors[] = 'The clinic email is not valid.';
        foreach (['facebook', 'instagram', 'x', 'youtube', 'tiktok', 'map_link'] as $k) {
            if (input($k) !== '' && !preg_match('#^https://#i', input($k))) $errors[] = ucfirst($k) . ' link must start with https://';
        }
        $images = [];
        foreach (['hero_image' => 'site', 'about_image' => 'site', 'location_image' => 'site'] as $field => $folder) {
            try {
                if ($p = Upload::image($field, $folder)) {
                    $images[$field] = $p;
                }
            } catch (RuntimeException $e) {
                $errors[] = $e->getMessage();
            }
        }
        if ($errors) {
            $this->fail('content', $errors);
        }
        $values = [];
        foreach (self::TEXT_KEYS as $k) {
            $values[$k] = input($k);
        }
        $values['clinic_name'] = strtoupper($values['clinic_name'] ?: 'SNOW WHITE DENTAL CLINIC');
        foreach ($values + $images as $k => $v) {
            DB::run('REPLACE INTO tbl_settings (setting_key, setting_value) VALUES (?, ?)', [$k, $v]);
        }
        DB::update('tbl_company', ['comp_name' => $values['clinic_name']], 'comp_id = (SELECT comp_id FROM tbl_sites ORDER BY site_id LIMIT 1)');
        Audit::log('content_updated', 'settings', null, implode(', ', array_keys($images)) ?: 'text');
        flash('success', 'Website content saved.');
        redirect('content');
    }

    /** Add photos (several at once), a video file, or a YouTube link to the gallery */
    public function gallery()
    {
        $this->authorize('content');
        $this->requirePost();
        $caption = input('caption');
        if (mb_strlen($caption) > 200) {
            $this->fail('content#gallery', ['Gallery captions must be 200 characters or fewer.']);
        }
        $items = [];
        try {
            // several photos in one go: photos[] is split into single uploads for Upload::image()
            $files = $_FILES['photos'] ?? null;
            if ($files && is_array($files['name'])) {
                foreach (array_keys($files['name']) as $i) {
                    $_FILES['_photo'] = ['name' => $files['name'][$i], 'type' => $files['type'][$i], 'tmp_name' => $files['tmp_name'][$i],
                                         'error' => $files['error'][$i], 'size' => $files['size'][$i]];
                    if ($p = Upload::image('_photo', 'gallery')) {
                        $items[] = [$p, 'image'];
                    }
                }
            }
            if ($v = Upload::video('video', 'gallery')) {
                $items[] = [$v, 'video'];
            }
        } catch (RuntimeException $e) {
            $this->fail('content#gallery', [$e->getMessage()]);
        }
        if (input('youtube') !== '') {
            $yt = youtube_id(input('youtube'));
            if ($yt === '') {
                $this->fail('content#gallery', ['That YouTube link was not recognised. Copy the link from the Share button on YouTube.']);
            }
            $items[] = [$yt, 'youtube'];
        }
        if (!$items) {
            $this->fail('content#gallery', ['Choose photos, a video file, or paste a YouTube link.']);
        }
        $order = (int) DB::value('SELECT COALESCE(MAX(display_order), 0) FROM tbl_gallery');
        foreach ($items as [$path, $type]) {
            $id = DB::insert('tbl_gallery', [
                'file_path' => $path, 'media_type' => $type, 'caption' => $caption, 'display_order' => ++$order,
            ]);
            Audit::log('gallery_added', 'gallery', $id, $type);
        }
        flash('success', count($items) . ' item(s) added to the gallery.');
        redirect('content#gallery');
    }

    public function removephoto($id = 0)
    {
        $this->authorize('content');
        $this->requirePost();
        $g = DB::one('SELECT * FROM tbl_gallery WHERE gallery_id = ?', [(int) $id]) ?: $this->notFound();
        $caption = input('caption');
        if (mb_strlen($caption) > 200) {
            $this->fail('content#gallery', ['Gallery captions must be 200 characters or fewer.']);
        }
        DB::run('DELETE FROM tbl_gallery WHERE gallery_id = ?', [$g['gallery_id']]);
        if (strpos($g['file_path'], 'uploads/gallery/') === 0 && is_file(ROOT . '/' . $g['file_path'])) {
            unlink(ROOT . '/' . $g['file_path']);
        }
        Audit::log('gallery_removed', 'gallery', (int) $g['gallery_id']);
        redirect('content#gallery');
    }

    public function editgallery($id = 0)
    {
        $this->authorize('content');
        $this->requirePost();
        $g = DB::one('SELECT * FROM tbl_gallery WHERE gallery_id = ?', [(int) $id]) ?: $this->notFound();

        $hasPhoto = isset($_FILES['photo']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $hasVideo = isset($_FILES['video']) && ($_FILES['video']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $youtube = input('youtube');
        if ((int) $hasPhoto + (int) $hasVideo + (int) ($youtube !== '') > 1) {
            $this->fail('content#gallery', ['Choose only one replacement: photo, video, or YouTube link.']);
        }

        $path = $g['file_path'];
        $type = $g['media_type'] ?? 'image';
        try {
            if ($hasPhoto) {
                $path = Upload::image('photo', 'gallery');
                $type = 'image';
            } elseif ($hasVideo) {
                $path = Upload::video('video', 'gallery');
                $type = 'video';
            } elseif ($youtube !== '') {
                $path = youtube_id($youtube);
                if ($path === '') {
                    $this->fail('content#gallery', ['That YouTube link was not recognised. Copy the link from the Share button on YouTube.']);
                }
                $type = 'youtube';
            }
        } catch (RuntimeException $e) {
            $this->fail('content#gallery', [$e->getMessage()]);
        }

        DB::update('tbl_gallery', [
            'file_path' => $path,
            'media_type' => $type,
            'caption' => $caption,
        ], 'gallery_id = ?', [$g['gallery_id']]);

        if ($path !== $g['file_path'] && strpos($g['file_path'], 'uploads/gallery/') === 0 && is_file(ROOT . '/' . $g['file_path'])) {
            unlink(ROOT . '/' . $g['file_path']);
        }
        Audit::log('gallery_updated', 'gallery', (int) $g['gallery_id'], $type);
        flash('success', 'Gallery item updated.');
        redirect('content#gallery');
    }
}
