<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\EmailChangeRequest;
use App\Models\Subscription;
use App\Services\ReaderLibrary;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Auth\Events\Verified;

class AuthController extends Controller {
    public function showLogin(Request $request) {
        if ($request->filled('reader')) {
            $chapter = \App\Models\Chapter::published()->find($request->integer('reader'), ['id', 'novel_id']);
            if ($chapter) {
                $position = max(0, min(100, round($request->float('at'), 2)));
                $target = route('novel.read', [$chapter->novel_id, $chapter->id]);
                $discussion = $request->boolean('discussion') ? '&comments=1' : '';
                redirect()->setIntendedUrl($target.'#read='.$position.$discussion);
            }
        } elseif ($request->filled('forumTopic')) {
            $topic = \App\Forum\Models\Thread::visibleTo(null)->find($request->integer('forumTopic'));
            if ($topic) redirect()->setIntendedUrl($topic->url().'#discussion');
        } elseif ($request->filled('postDiscussion') || $request->filled('blogPost')) {
            $discussion = $request->filled('postDiscussion');
            $post = \App\Models\Post::published()->find($request->integer($discussion ? 'postDiscussion' : 'blogPost'));
            if ($post) redirect()->setIntendedUrl($post->url.($discussion ? '#discussion' : ''));
        } elseif ($request->filled('reviewDiscussion') || $request->filled('review')) {
            $discussion = $request->filled('reviewDiscussion');
            $id = $request->integer($discussion ? 'reviewDiscussion' : 'review');
            if (\App\Models\Review::forShelf()->whereKey($id)->exists()) {
                redirect()->setIntendedUrl(route('reviews.show',$id).($discussion ? '#discussion' : ''));
            }
        } elseif ($request->filled('writeReview')) {
            $id = $request->integer('novel_id');
            redirect()->setIntendedUrl(route('reviews.create',$id ? ['novel_id'=>$id] : []));
        } elseif ($request->filled('bookDiscussion') || $request->filled('bookSupport')) {
            $support = $request->filled('bookSupport');
            $book = $request->integer($support ? 'bookSupport' : 'bookDiscussion');
            if (\App\Models\Novel::whereKey($book)->where('is_published', true)->exists()) {
                redirect()->setIntendedUrl(route('novel.show', $book).($support ? '#support' : '#discussion'));
            }
        }

        return view('auth.login');
    }

    public function showRegister() { return view('auth.register'); }

    public function login(Request $request) {
        $data = $request->validate(['login' => 'required|string', 'password' => 'required']);
        $login = $data['login'];

        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $credentials = [$field => $login, 'password' => $data['password']];

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            return redirect()->intended('/');
        }
        return back()->withInput($request->only('login'))->withErrors(['login' => 'Неверный логин или пароль']);
    }

    public function register(Request $request) {
        $data = $request->validate([
            'name'     => 'required|string|max:255',
            'username' => 'required|string|min:3|max:30|alpha_dash|unique:users',
            'email'    => 'required|email|unique:users',
            'social_link' => 'required|string',
            'password' => 'required|string|min:8|confirmed'
        ], [
            'name.required'=>'Укажите отображаемое имя.',
            'name.max'=>'В имени допускается до 255 символов.',
            'birth_date.required'=>'Укажите дату рождения вместе с полом.',
            'gender.required'=>'Выберите пол или вариант «Не указывать».',
            'social_link.url'=>'Укажите ссылку с https:// или http://.',
            'donation_link.url'=>'Укажите ссылку для поддержки с https:// или http://.',
            'bio.max'=>'Сократите текст до 1 000 символов.',
            'username.unique'    => 'Этот логин уже занят.',
            'username.alpha_dash'=> 'Логин может содержать только латинские буквы, цифры и символ _.',
            'username.min'       => 'Логин должен быть не короче 3 символов.',
            'username.max'       => 'Логин не может быть длиннее 30 символов.',
            'email.unique'       => 'Этот email уже зарегистрирован.',
        ]);
        $user = User::create([
            'name'        => $data['name'],
            'username'    => strtolower($data['username']),
            'email'       => $data['email'],
            'social_link' => $data['social_link'],
            'password'    => Hash::make($data['password'])
        ]);
        $user->sendEmailVerificationNotification();
        Auth::login($user);
        return redirect('/')->with('success', 'Проверьте почту — на неё отправлена ссылка для подтверждения.');
    }

    public function logout(Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }

    public function profile(Request $request, ReaderLibrary $library)
    {
        $user = $request->user();
        $isAuthor = $user->hasRole(['author','super_admin']);
        $section = $request->string('section')->toString();
        if (!in_array($section,['purchases','transactions','requests'],true) || ($section==='requests' && !$isAuthor)) {
            $section = 'overview';
        }
        $counts = $library->counts($user);
        $recent = $library->books($user)->whereNotNull('visited_at')->where('book_percent', '<', 100)
            ->orderByDesc('visited_at')->orderByDesc('chapter_id')->limit(4)->get();
        $saved = $library->books($user)->whereNotNull('saved_id')->orderByDesc('saved_at')->orderByDesc('saved_id')->limit(5)->get();
        $active = Subscription::where('user_id',$user->id)->where('status','active')
            ->where(fn($q)=>$q->whereNull('expires_at')->orWhere('expires_at','>',now()));
        $subscriptions = $active->count();
        $plans = $section==='purchases' ? $active->with(['novel','author'])->latest('id')->paginate(12)->withQueryString() : null;
        $payments = $section==='transactions' ? $user->transactions()->latest('id')->paginate(15)->withQueryString() : null;
        return view('auth.profile',compact('user','isAuthor','counts','recent','saved','subscriptions','section','plans','payments'));
    }

    public function settings(Request $request)
    {
        $user = $request->user();
        $emailChange = EmailChangeRequest::where('user_id',$user->id)
            ->whereIn('status',[EmailChangeRequest::STATUS_PENDING_CODE,EmailChangeRequest::STATUS_AWAITING_ADMIN])
            ->latest('id')->first();

        return view('auth.settings',compact('user','emailChange'));
    }

    public function updateProfile(Request $request) {
        $user = $request->user();

        foreach (['avatar'=>['avatar','avatars',5120],'banner'=>['banner_image','banners',10240]] as $key=>[$attribute,$folder,$limit]) {
            if (!$request->hasFile($key) && $request->input('upload') !== $key) continue;
            if ($key==='banner' && !$user->can_set_banner) abort(403);
            $request->validate([$key=>['required','image','mimes:jpeg,png,webp,gif','max:'.$limit]], [
                "$key.required"=>'Сначала выберите изображение.', "$key.image"=>'Выберите изображение.',
                "$key.mimes"=>'Допустимы JPG, PNG, GIF и WebP.', "$key.max"=>'Размер файла превышает лимит.',
            ]);
            $disk = config('filesystems.media');
            $old = $user->$attribute;
            $path = $request->file($key)->store($folder,$disk);
            if (!$path) return back()->withErrors([$key=>'Не удалось сохранить файл. Повторите попытку.']);
            $user->$attribute = $path;
            $user->saveOrFail();
            if ($old && str_starts_with($old,$folder.'/') && $path !== $old) {
                Storage::disk($disk)->delete($old);
            }
            return back()->with('success',$key==='avatar' ? 'Аватар обновлён.' : 'Обложка профиля обновлена.');
        }

        $rules = [
            'name'          => 'required|string|max:255',
            'username'      => 'nullable|string|min:3|max:30|alpha_dash:ascii|unique:users,username,' . $user->id,
            'social_link'   => 'nullable|url:http,https|max:255',
            'donation_link' => 'nullable|url:http,https|max:255',
            'bio'           => 'nullable|string|max:1000',
            'bundle_discount' => 'nullable|integer|min:0|max:90',
        ];
        if (!$user->username && $request->filled('username') && is_string($request->username)) {
            $request->merge(['username'=>strtolower($request->username)]);
        }
        if (!$user->birth_date && ($request->filled('birth_date') || $request->filled('gender'))) {
            $rules['birth_date'] = 'required|date|before:' . now()->subYears(5)->toDateString() . '|after:1920-01-01';
        }
        if (!$user->gender && ($request->filled('birth_date') || $request->filled('gender'))) {
            $rules['gender'] = 'required|in:male,female,hidden';
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('commenter_badges')) {
            $rules['commenter_badge_id'] = 'nullable|exists:commenter_badges,id';
            $rules['commenter_background_id'] = 'nullable|exists:commenter_backgrounds,id';
        }
        $request->validate($rules, [
            'name.required'=>'Укажите отображаемое имя.',
            'name.max'=>'В имени допускается до 255 символов.',
            'birth_date.required'=>'Укажите дату рождения вместе с полом.',
            'gender.required'=>'Выберите пол или вариант «Не указывать».',
            'social_link.url'=>'Укажите ссылку с https:// или http://.',
            'donation_link.url'=>'Укажите ссылку для поддержки с https:// или http://.',
            'bio.max'=>'Сократите текст до 1 000 символов.',
            'username.unique'    => 'Этот логин уже занят.',
            'username.alpha_dash'=> 'Логин может содержать только латинские буквы, цифры и символ _.',
            'username.min'       => 'Логин должен быть не короче 3 символов.',
            'birth_date.before'  => 'Слишком маленький возраст.',
            'birth_date.after'   => 'Слишком ранняя дата.',
            'gender.in'          => 'Выберите вариант из списка.',
        ]);

        if (!$user->birth_date && $request->filled('birth_date')) {
            $user->birth_date = $request->birth_date;
        }
        if (!$user->gender && $request->filled('gender')) {
            $user->gender = $request->gender;
        }

        $user->name = $request->name;
        if ($request->filled('username') && empty($user->username)) {
            $user->username = strtolower($request->username);
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('commenter_badges')) {
            if ($request->has('commenter_badge_id')) $user->commenter_badge_id = $request->commenter_badge_id ?: null;
            if ($request->has('commenter_background_id')) $user->commenter_background_id = $request->commenter_background_id ?: null;
        }
        if ($request->has('social_link')) $user->social_link = $request->social_link;

        if ($request->has('donation_link') && $user->donation_link !== $request->donation_link) {
            $user->donation_link = $request->donation_link;
            $user->is_donation_link_approved = false;
        }

        if ($request->has('bio')) {
            if (!$request->filled('bio')) $user->bio = null;
            $user->bio_pending = $request->bio !== $user->bio ? $request->bio : null;
        }

        if ($request->has('bundle_discount') && $user->hasRole(['author','super_admin'])) {
            $user->bundle_discount = $request->bundle_discount ?? 15;
        }

        $user->save();

        return back()->with('success', 'Профиль обновлен');
    }

    public function verifyEmail(\Illuminate\Http\Request $request, $id, $hash) {
        $user = User::findOrFail($id);
        if (!hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            abort(403);
        }
        if ($user->hasVerifiedEmail()) {
            return redirect()->route('profile')->with('success', 'Почта уже подтверждена.');
        }
        $user->markEmailAsVerified();
        event(new Verified($user));
        return redirect()->route('profile')->with('success', 'Почта успешно подтверждена!');
    }

    public function resendVerification(\Illuminate\Http\Request $request) {
        if (Auth::user()->hasVerifiedEmail()) {
            return redirect()->route('profile')->with('success', 'Почта уже подтверждена.');
        }
        Auth::user()->sendEmailVerificationNotification();
        return back()->with('success', 'Ссылка для подтверждения отправлена на почту.');
    }
}
