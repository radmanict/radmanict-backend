<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademyCategory;
use App\Models\AcademyCourse;
use App\Models\AcademyCourseChapter;
use App\Models\AcademyInstructor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AcademyManagementController extends Controller
{
    private function courseQuery() {
        return AcademyCourse::with(['category:id,name,slug','instructor:id,name,slug,title,avatar','chapters.lessons'])->orderBy('sort_order')->latest('updated_at');
    }
    public function page(): JsonResponse {
        $row=DB::table('academy_page_settings')->first();
        return response()->json(['data'=>$row?json_decode($row->content,true):$this->defaultPage()]);
    }
    private function defaultPage(): array {
        return [
            'hero'=>['eyebrow'=>'RADMAN ACADEMY','title'=>'مهارت‌هایی برای آینده‌ای که می‌سازی','description'=>'یادگیری عمیق، تجربه‌محور و متناسب با مسیر حرفه‌ای شما.','image'=>'','image_alt'=>'فضای آموزشی آکادمی رادمان','primary_label'=>'مشاهده دوره‌ها','primary_href'=>'#courses','secondary_label'=>'آشنایی با آکادمی','secondary_href'=>'#why-academy'],
            'why_academy'=>['eyebrow'=>'WHY RADMAN','title'=>'فقط یاد نگیر؛ توانمند شو.','description'=>'یادگیری را به تجربه، مهارت و نتیجه واقعی تبدیل کن.','items'=>[['title'=>'یادگیری با نگاه واقعی','description'=>'تمرکز بر مسئله‌ها و پروژه‌های دنیای واقعی.'],['title'=>'مسیر روشن و هدفمند','description'=>'ساختار آموزشی مرحله‌به‌مرحله و قابل پیگیری.'],['title'=>'مدرس‌های متخصص','description'=>'آموزش توسط افراد باتجربه و فعال در صنعت.'],['title'=>'آزادی در شیوه یادگیری','description'=>'انتخاب بین کلاس آنلاین و دوره ویدیویی.'],['title'=>'مهارت کاربردی','description'=>'تمرین، پروژه و خروجی قابل ارائه.'],['title'=>'نگاه فراتر از آموزش','description'=>'پیوند مهارت فنی با رشد حرفه‌ای.']]],
            'learning_formats'=>[['key'=>'online','title'=>'کلاس‌های آنلاین تعاملی','description'=>'یادگیری زنده و ارتباط مستقیم با مدرس.','href'=>'/academy/online','enabled'=>true],['key'=>'video','title'=>'دوره‌های ویدیویی','description'=>'یادگیری منعطف، فصل‌به‌فصل و در هر زمان.','href'=>'/academy/video','enabled'=>true]],
            'sections'=>['categories'=>true,'courses'=>true,'instructors'=>true,'why_academy'=>true,'learning_formats'=>true],
            'blog'=>['enabled'=>true,'title'=>'دوره‌های پیشنهادی در وبلاگ','description'=>'دوره‌های منتخب آکادمی را در مطالب مرتبط نمایش دهید.'],
            'seo'=>['title'=>'آکادمی رادمان | آموزش تخصصی فناوری','description'=>'دوره‌های آنلاین و ویدیویی رادمان در فناوری، برنامه‌نویسی و مدیریت.']
        ];
    }
    public function savePage(Request $request): JsonResponse {
        $data=$request->validate(['hero'=>'required|array','why_academy'=>'required|array','learning_formats'=>'required|array','sections'=>'required|array','blog'=>'required|array','seo'=>'required|array']);
        DB::table('academy_page_settings')->updateOrInsert(['id'=>1],['content'=>json_encode($data,JSON_UNESCAPED_UNICODE),'updated_at'=>now(),'created_at'=>now()]);
        return response()->json(['message'=>'ساختار صفحه آکادمی ذخیره شد.','data'=>$data]);
    }
    public function learningPaths(): JsonResponse
    {
        return response()->json(['data' => DB::table('academy_learning_paths')->orderBy('sort_order')->orderBy('title')->get()]);
    }

    public function saveLearningPath(Request $request, ?string $path = null): JsonResponse
    {
        $data = $request->validate([
            'title' => 'required|string|max:180',
            'slug' => ['required', 'alpha_dash', 'max:200', Rule::unique('academy_learning_paths', 'slug')->ignore($path)],
            'subtitle' => 'nullable|string|max:240',
            'description' => 'nullable|string|max:5000',
            'cover_image' => 'nullable|string|max:1000',
            'icon' => 'nullable|string|max:80',
            'course_ids' => 'nullable|array|max:100',
            'course_ids.*' => 'integer|exists:academy_courses,id',
            'outcomes' => 'nullable|array|max:30',
            'outcomes.*' => 'string|max:300',
            'is_active' => 'sometimes|boolean',
            'sort_order' => 'sometimes|integer|min:0|max:9999',
            'seo_title' => 'nullable|string|max:220',
            'seo_description' => 'nullable|string|max:500',
        ]);
        $data['course_ids'] = json_encode($data['course_ids'] ?? [], JSON_UNESCAPED_UNICODE);
        $data['outcomes'] = json_encode($data['outcomes'] ?? [], JSON_UNESCAPED_UNICODE);
        $data['is_active'] = $data['is_active'] ?? true;
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['updated_at'] = now();
        if ($path) {
            $exists = DB::table('academy_learning_paths')->where('id', $path)->exists();
            abort_unless($exists, 404);
            DB::table('academy_learning_paths')->where('id', $path)->update($data);
            $id = (int) $path;
        } else {
            $data['created_at'] = now();
            $id = DB::table('academy_learning_paths')->insertGetId($data);
        }
        return response()->json(['message' => 'مسیر یادگیری ذخیره شد.', 'data' => DB::table('academy_learning_paths')->where('id', $id)->first()]);
    }

    public function deleteLearningPath(string $path): JsonResponse
    {
        $deleted = DB::table('academy_learning_paths')->where('id', $path)->delete();
        abort_unless($deleted, 404);
        return response()->json(['message' => 'مسیر یادگیری حذف شد.']);
    }

    public function categories(): JsonResponse {
        return response()->json(['data'=>AcademyCategory::with(['children'=>fn($q)=>$q->withCount('courses')->orderBy('sort_order')->orderBy('name')])->withCount('courses')->orderBy('sort_order')->orderBy('name')->get()]);
    }
    public function saveCategory(Request $r, ?string $category=null): JsonResponse {
        $x=$category?AcademyCategory::findOrFail($category):new AcademyCategory();
        $d=$r->validate(['name'=>'required|string|max:120','slug'=>['required','alpha_dash','max:140',Rule::unique('academy_categories','slug')->ignore($x->id)],'icon'=>'nullable|string|max:80','description'=>'nullable|string|max:500','parent_id'=>'nullable|integer|exists:academy_categories,id','is_active'=>'sometimes|boolean','sort_order'=>'sometimes|integer|min:0|max:9999']);
        $x->fill($d)->save(); return response()->json(['message'=>'دسته‌بندی آکادمی ذخیره شد.','data'=>$x->loadCount('courses')]);
    }
    public function deleteCategory(string $category): JsonResponse {
        $x=AcademyCategory::findOrFail($category); if($x->courses()->exists() || $x->children()->exists()) return response()->json(['message'=>'این دسته‌بندی دارای دوره یا زیرمجموعه است؛ ابتدا وابستگی‌ها را منتقل کنید.'],422);
        $x->delete(); return response()->json(['message'=>'دسته‌بندی حذف شد.']);
    }
    public function instructors(): JsonResponse {
        return response()->json(['data'=>AcademyInstructor::withCount('courses')->orderBy('sort_order')->orderBy('name')->get()]);
    }
    public function saveInstructor(Request $r, ?string $instructor=null): JsonResponse {
        $x=$instructor?AcademyInstructor::findOrFail($instructor):new AcademyInstructor();
        $d=$r->validate(['name'=>'required|string|max:160','slug'=>['required','alpha_dash','max:180',Rule::unique('academy_instructors','slug')->ignore($x->id)],'title'=>'nullable|string|max:180','avatar'=>'nullable|string|max:1000','bio'=>'nullable|string|max:12000','expertise'=>'nullable|array|max:20','expertise.*'=>'string|max:100','website'=>'nullable|url|max:500','linkedin'=>'nullable|url|max:500','is_active'=>'sometimes|boolean','sort_order'=>'sometimes|integer|min:0|max:9999','approval_status'=>['sometimes',Rule::in(['pending','approved','rejected'])],'application_notes'=>'nullable|string|max:5000']);
        $x->fill($d)->save(); return response()->json(['message'=>'اطلاعات مدرس ذخیره شد.','data'=>$x->loadCount('courses')]);
    }
    public function deleteInstructor(string $instructor): JsonResponse {
        $x=AcademyInstructor::findOrFail($instructor); if($x->courses()->exists()) return response()->json(['message'=>'این مدرس به دوره متصل است؛ ابتدا مدرس دوره‌ها را تغییر دهید.'],422);
        $x->delete(); return response()->json(['message'=>'مدرس حذف شد.']);
    }
    public function courses(Request $r): JsonResponse {
        $q=$this->courseQuery();
        if($r->filled('type') && in_array($r->type,['online','video'],true)) $q->where('type',$r->type);
        if($r->filled('status')) $q->where('course_status',$r->status);
        if($r->filled('q')) $q->where(fn($x)=>$x->where('title','ilike','%'.$r->q.'%')->orWhere('slug','ilike','%'.$r->q.'%'));
        $p=$q->paginate(min(max((int)$r->input('per_page',30),1),100));
        return response()->json(['data'=>$p->items(),'meta'=>['current_page'=>$p->currentPage(),'last_page'=>$p->lastPage(),'total'=>$p->total()]]);
    }
    public function showCourse(string $course): JsonResponse { return response()->json(['data'=>$this->courseQuery()->findOrFail($course)]); }
    private function courseRules(Request $r, ?AcademyCourse $course=null): array {
        return $r->validate([
            'category_id'=>'nullable|integer|exists:academy_categories,id','instructor_id'=>'nullable|integer|exists:academy_instructors,id',
            'type'=>['required',Rule::in(['online','video'])],'title'=>'required|string|max:220','slug'=>['required','alpha_dash','max:240',Rule::unique('academy_courses','slug')->ignore($course?->id)],
            'subtitle'=>'nullable|string|max:300','excerpt'=>'nullable|string|max:1200','description'=>'nullable|string|max:200000',
            'cover_image'=>'nullable|string|max:1000','cover_alt'=>'nullable|string|max:220','level'=>'nullable|string|max:40',
            'duration_minutes'=>'sometimes|integer|min:0|max:100000','lesson_count'=>'sometimes|integer|min:0|max:10000',
            'production_status'=>['required',Rule::in(['recording','preregistration','completed'])],
            'access_type'=>['required',Rule::in(['free','premium','purchase','premium_or_purchase'])],'price'=>'sometimes|numeric|min:0|max:999999999','old_price'=>'nullable|numeric|min:0|max:999999999','currency'=>'sometimes|string|max:8',
            'course_status'=>['required',Rule::in(['draft','published','scheduled'])],'is_featured'=>'sometimes|boolean','show_on_academy_home'=>'sometimes|boolean','show_in_blog'=>'sometimes|boolean','is_active'=>'sometimes|boolean','sort_order'=>'sometimes|integer|min:0|max:9999',
            'learning_outcomes'=>'nullable|array|max:30','learning_outcomes.*'=>'string|max:500','requirements'=>'nullable|array|max:30','requirements.*'=>'string|max:500',
            'seo'=>'nullable|array','published_at'=>'nullable|date','schedule_details'=>'nullable|string|max:5000','starts_at'=>'nullable|date','ends_at'=>'nullable|date|after_or_equal:starts_at','capacity'=>'nullable|integer|min:1|max:100000','meeting_url'=>'nullable|string|max:1500',
            'chapters'=>'nullable|array|max:100','chapters.*.id'=>'nullable|integer','chapters.*.title'=>'required|string|max:220','chapters.*.description'=>'nullable|string|max:2000','chapters.*.sort_order'=>'sometimes|integer|min:0','chapters.*.is_preview'=>'sometimes|boolean',
            'chapters.*.lessons'=>'nullable|array|max:200','chapters.*.lessons.*.title'=>'required|string|max:220','chapters.*.lessons.*.description'=>'nullable|string|max:2000','chapters.*.lessons.*.video_url'=>'nullable|string|max:1500','chapters.*.lessons.*.duration_seconds'=>'sometimes|integer|min:0','chapters.*.lessons.*.is_preview'=>'sometimes|boolean','chapters.*.lessons.*.is_published'=>'sometimes|boolean','chapters.*.lessons.*.sort_order'=>'sometimes|integer|min:0'
        ]);
    }
    public function storeCourse(Request $r): JsonResponse {
        $d=$this->courseRules($r); $chapters=$d['chapters']??[]; unset($d['chapters']);
        if(($d['course_status']??'draft')==='published' && empty($d['published_at'])) $d['published_at']=now();
        $course=DB::transaction(function() use($d,$chapters){$x=AcademyCourse::create($d);$this->syncChapters($x,$chapters);return $x;});
        return response()->json(['message'=>'دوره با موفقیت ایجاد شد.','data'=>$this->courseQuery()->findOrFail($course->id)],201);
    }
    public function updateCourse(Request $r,string $course): JsonResponse {
        $x=AcademyCourse::findOrFail($course); $d=$this->courseRules($r,$x); $chapters=$d['chapters']??null; unset($d['chapters']);
        if(($d['course_status']??$x->course_status)==='published' && empty($d['published_at']) && !$x->published_at) $d['published_at']=now();
        DB::transaction(function() use($x,$d,$chapters){$x->update($d);if($chapters!==null)$this->syncChapters($x,$chapters);});
        return response()->json(['message'=>'دوره به‌روزرسانی شد.','data'=>$this->courseQuery()->findOrFail($x->id)]);
    }
    private function syncChapters(AcademyCourse $course,array $chapters): void {
        $course->chapters()->delete();
        foreach($chapters as $i=>$chapter){
            $lessons=$chapter['lessons']??[]; unset($chapter['lessons'],$chapter['id']);
            $created=$course->chapters()->create(array_merge($chapter,['sort_order'=>$chapter['sort_order']??$i]));
            foreach($lessons as $j=>$lesson) $created->lessons()->create(array_merge($lesson,['sort_order'=>$lesson['sort_order']??$j]));
        }
        $course->update(['lesson_count'=>array_sum(array_map(fn($c)=>count($c['lessons']??[]),$chapters))]);
    }
    public function deleteCourse(string $course): JsonResponse { AcademyCourse::findOrFail($course)->delete();return response()->json(['message'=>'دوره به زباله‌دان منتقل شد.']); }

    public function submitInstructorApplication(Request $request): JsonResponse
    {
        $data = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email|max:180',
            'phone' => 'required|string|max:30',
            'city' => 'nullable|string|max:100',
            'linkedin' => 'nullable|url|max:500',
            'expertise' => 'required|string|max:120',
            'teaching_experience' => 'nullable|string|max:40',
            'website' => 'nullable|url|max:500',
            'course_title' => 'nullable|string|max:220',
            'bio' => 'required|string|min:30|max:5000',
            'additional_notes' => 'nullable|string|max:3000',
            'resume' => 'required|file|mimes:pdf,doc,docx|max:10240',
            'teaching_sample' => 'nullable|file|mimes:pdf,ppt,pptx,mp4,mov|max:30720',
            'consent' => 'accepted',
        ]);

        $resume = $request->file('resume');
        $resumePath = $resume->store('academy-applications/resumes');
        $sample = $request->file('teaching_sample');
        $samplePath = $sample?->store('academy-applications/samples');

        $id = DB::table('academy_instructor_applications')->insertGetId([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'city' => $data['city'] ?? null,
            'linkedin' => $data['linkedin'] ?? null,
            'expertise' => $data['expertise'],
            'teaching_experience' => $data['teaching_experience'] ?? null,
            'website' => $data['website'] ?? null,
            'course_title' => $data['course_title'] ?? null,
            'bio' => $data['bio'],
            'additional_notes' => $data['additional_notes'] ?? null,
            'resume_path' => $resumePath,
            'resume_original_name' => $resume->getClientOriginalName(),
            'teaching_sample_path' => $samplePath,
            'teaching_sample_original_name' => $sample?->getClientOriginalName(),
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'message' => 'درخواست همکاری آموزشی شما با موفقیت ثبت شد.',
            'data' => ['id' => $id, 'status' => 'pending'],
        ], 201);
    }

    public function instructorApplications(Request $request): JsonResponse
    {
        $query = DB::table('academy_instructor_applications')->orderByDesc('created_at');
        if ($request->filled('status') && in_array($request->query('status'), ['pending', 'reviewing', 'approved', 'rejected'], true)) {
            $query->where('status', $request->query('status'));
        }
        $page = $query->paginate(min(max((int) $request->input('per_page', 20), 1), 100));
        $page->getCollection()->transform(function ($application): object {
            unset($application->resume_path, $application->teaching_sample_path);
            return $application;
        });
        return response()->json(['data' => $page->items(), 'meta' => [
            'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total(),
        ]]);
    }

    public function updateInstructorApplication(Request $request, string $application): JsonResponse
    {
        abort_unless(DB::table('academy_instructor_applications')->where('id', $application)->exists(), 404);
        $data = $request->validate([
            'status' => ['required', Rule::in(['pending', 'reviewing', 'approved', 'rejected'])],
            'admin_notes' => 'nullable|string|max:5000',
        ]);
        DB::table('academy_instructor_applications')->where('id', $application)->update([
            'status' => $data['status'],
            'admin_notes' => $data['admin_notes'] ?? null,
            'updated_at' => now(),
        ]);
        return response()->json(['message' => 'وضعیت درخواست همکاری به‌روزرسانی شد.']);
    }

    public function downloadInstructorSample(string $application)
    {
        $record = DB::table('academy_instructor_applications')->where('id', $application)->first();
        abort_unless($record && $record->teaching_sample_path && Storage::disk('local')->exists($record->teaching_sample_path), 404);
        return Storage::disk('local')->download($record->teaching_sample_path, $record->teaching_sample_original_name ?: basename($record->teaching_sample_path));
    }

    public function downloadInstructorResume(string $application)
    {
        $record = DB::table('academy_instructor_applications')->where('id', $application)->first();
        abort_unless($record && $record->resume_path && Storage::disk('local')->exists($record->resume_path), 404);
        return Storage::disk('local')->download($record->resume_path, $record->resume_original_name);
    }

    public function upload(Request $r): JsonResponse {
        $d=$r->validate(['image'=>['required','image','mimes:jpg,jpeg,png,webp,avif','max:5120']]);
        $path=$d['image']->storePublicly('academy','public');
        if (!$path || !Storage::disk('public')->exists($path)) {
            return response()->json(['message'=>'ذخیره تصویر روی فضای عمومی سرور ناموفق بود. دسترسی نوشتن پوشه storage را بررسی کنید.'], 500);
        }
        $url='/api/v1/academy-media/'.implode('/', array_map('rawurlencode', explode('/', $path)));
        return response()->json(['data'=>['url'=>$url,'path'=>$path]], 201);
    }
    public function publicMedia(string $path) {
        if (!str_starts_with($path, 'academy/') || str_contains($path, '..')) {
            return response()->json(['message'=>'مسیر فایل معتبر نیست.'], 404);
        }
        $disk=Storage::disk('public');
        if (!$disk->exists($path)) {
            return response()->json(['message'=>'تصویر موردنظر پیدا نشد.'], 404);
        }
        return $disk->response($path, basename($path), [
            'Cache-Control'=>'public, max-age=86400',
            'X-Content-Type-Options'=>'nosniff',
        ]);
    }
    public function publicPage(): JsonResponse {
        $row=DB::table('academy_page_settings')->first();
        return response()->json(['data'=>$row?json_decode($row->content,true):$this->defaultPage()]);
    }
    private function publicCourseVisibility($query): void {
        $query->where('is_active', true)->where(function ($visible): void {
            $visible->where('course_status', 'published')
                ->orWhere(fn ($scheduled) => $scheduled->where('course_status', 'scheduled')
                    ->whereNotNull('published_at')->where('published_at', '<=', now()));
        });
    }
    public function publicLearningPaths(): JsonResponse
    {
        $paths = DB::table('academy_learning_paths')->where('is_active', true)->orderBy('sort_order')->orderBy('title')->get();
        $paths->transform(function ($path): object {
            $ids = json_decode($path->course_ids ?: '[]', true) ?: [];
            $path->outcomes = json_decode($path->outcomes ?: '[]', true) ?: [];
            $path->courses = empty($ids) ? collect() : AcademyCourse::with(['category:id,name,slug','instructor:id,name,slug,title,avatar'])
                ->whereIn('id', $ids)->where('is_active', true)
                ->where(function ($query): void { $this->publicCourseVisibility($query); })
                ->get()->each(fn (AcademyCourse $course) => $course->makeHidden(['meeting_url']));
            return $path;
        });
        return response()->json(['data' => $paths]);
    }

    public function publicCategories(): JsonResponse {
        return response()->json(['data'=>AcademyCategory::where('is_active',true)->whereNull('parent_id')
            ->with(['children'=>fn($q)=>$q->where('is_active',true)->withCount(['courses'=>fn($courses)=>$this->publicCourseVisibility($courses)])->orderBy('sort_order')->orderBy('name')])
            ->withCount(['courses'=>fn($q)=>$this->publicCourseVisibility($q)])
            ->orderBy('sort_order')->orderBy('name')->get()]);
    }
    public function publicInstructors(): JsonResponse {
        $instructors = AcademyInstructor::where('is_active', true)
            ->where('approval_status', 'approved')
            ->withCount(['courses' => fn ($query) => $this->publicCourseVisibility($query)])
            ->with(['courses' => function ($query): void {
                $this->publicCourseVisibility($query);
                $query->select([
                    'id', 'instructor_id', 'category_id', 'type', 'title', 'slug', 'excerpt',
                    'cover_image', 'cover_alt', 'level', 'duration_minutes', 'lesson_count',
                    'production_status', 'access_type', 'price', 'old_price', 'currency',
                ])->with('category:id,name,slug')->orderBy('sort_order')->latest('published_at');
            }])
            ->orderBy('sort_order')->orderBy('name')->get();

        $instructors->each(function (AcademyInstructor $instructor): void {
            $instructor->courses->each(fn (AcademyCourse $course) => $course->makeHidden(['meeting_url']));
        });

        return response()->json(['data' => $instructors]);
    }
    public function blogCourses(): JsonResponse {
        $courses=AcademyCourse::with(['category:id,name,slug','instructor:id,name,slug,title,avatar'])->where('is_active',true)->where('show_in_blog',true)
            ->where(function($q){$q->where('course_status','published')->orWhere(fn($scheduled)=>$scheduled->where('course_status','scheduled')->whereNotNull('published_at')->where('published_at','<=',now()));})
            ->orderBy('sort_order')->get();
        $courses->each(fn ($course) => $course->makeHidden(['meeting_url']));
        return response()->json(['data'=>$courses]);
    }
    public function publicIndex(): JsonResponse {
        $courses=AcademyCourse::with(['category:id,name,slug','instructor:id,name,slug,title,avatar'])->where('is_active',true)
            ->where(function($q){$q->where('course_status','published')->orWhere(fn($scheduled)=>$scheduled->where('course_status','scheduled')->whereNotNull('published_at')->where('published_at','<=',now()));})
            ->orderBy('sort_order')->latest('published_at')->get();
        $courses->each(fn ($course) => $course->makeHidden(['meeting_url']));
        return response()->json(['data'=>$courses]);
    }
    public function publicShow(string $slug): JsonResponse {
        $course=AcademyCourse::with(['category','instructor','chapters.lessons'])->where('slug',$slug)->where('is_active',true)
            ->where(function($q){$q->where('course_status','published')->orWhere(fn($scheduled)=>$scheduled->where('course_status','scheduled')->whereNotNull('published_at')->where('published_at','<=',now()));})
            ->firstOrFail();
        $course->makeHidden(['meeting_url']);
        if ($course->access_type !== 'free') {
            $course->chapters->each(function ($chapter): void {
                $chapter->lessons->each(function ($lesson): void {
                    if (!$lesson->is_preview) $lesson->makeHidden(['video_url']);
                });
            });
        }
        return response()->json(['data'=>$course]);
    }
}
