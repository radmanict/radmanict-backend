<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogTag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BlogManagementController extends Controller
{
    private function query(bool $trashed = false) {
        $q = BlogPost::with(['author:id,name','categories:id,name,slug','tags:id,name,slug'])->latest('updated_at');
        return $trashed ? $q->withTrashed() : $q;
    }
    private function data(BlogPost $post): array {
        return array_merge($post->toArray(), ['category_ids'=>$post->categories->pluck('id')->all(),'tag_ids'=>$post->tags->pluck('id')->all()]);
    }
    public function index(Request $request): JsonResponse {
        $q=$this->query();
        if($request->filled('status') && in_array($request->status,['draft','published','scheduled'],true)) $q->where('status',$request->status);
        if($request->boolean('featured')) $q->where('is_featured',true);
        if($request->filled('q')) $q->where(fn($x)=>$x->where('title','ilike','%'.$request->q.'%')->orWhere('slug','ilike','%'.$request->q.'%'));
        $p=$q->paginate(min(max((int)$request->input('per_page',20),1),100));
        return response()->json(['data'=>array_map(fn($x)=>$this->data($x),$p->items()),'meta'=>['current_page'=>$p->currentPage(),'last_page'=>$p->lastPage(),'total'=>$p->total()]]);
    }
    public function show(string $post): JsonResponse { return response()->json(['data'=>$this->data($this->query()->findOrFail($post))]); }
    private function readingMinutes(?string $content): int {
        $plainText = html_entity_decode(strip_tags($content ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        preg_match_all('/[\p{L}\p{N}]+/u', $plainText, $matches);
        return max(1, (int) ceil(count($matches[0]) / 200));
    }
    private function rules(Request $request, ?BlogPost $post=null): array {
        return $request->validate([
            'title'=>['required','string','max:220'],'slug'=>['required','alpha_dash','max:240',$post ? Rule::unique('blog_posts','slug')->ignore($post->id) : Rule::unique('blog_posts','slug')],
            'excerpt'=>['nullable','string','max:600'],'content'=>['nullable','string','max:200000'],
            'title_en'=>['nullable','string','max:220'],'slug_en'=>['nullable','required_with:title_en','alpha_dash','max:240',$post ? Rule::unique('blog_posts','slug_en')->ignore($post->id) : Rule::unique('blog_posts','slug_en')],
            'excerpt_en'=>['nullable','string','max:600'],'content_en'=>['nullable','string','max:200000'],'cover_alt_en'=>['nullable','string','max:220'],
            'seo_title_en'=>['nullable','string','max:220'],'seo_description_en'=>['nullable','string','max:320'],
            'cover_image'=>['nullable','string','max:1000'],'cover_alt'=>['nullable','string','max:220'],
            'status'=>['required',Rule::in(['draft','published','scheduled'])],'is_featured'=>['sometimes','boolean'],'show_on_home'=>['sometimes','boolean'],
            'seo_title'=>['nullable','string','max:220'],'seo_description'=>['nullable','string','max:320'],'canonical_url'=>['nullable','url','max:1000'],'focus_keyword'=>['nullable','string','max:160'],
            'published_at'=>['nullable','date'],'category_ids'=>['sometimes','array','max:10'],'category_ids.*'=>['integer','exists:blog_categories,id'],
            'tag_ids'=>['sometimes','array','max:30'],'tag_ids.*'=>['integer','exists:blog_tags,id'],
        ]);
    }
    public function store(Request $request): JsonResponse {
        $d=$this->rules($request); $cats=$d['category_ids']??[]; $tags=$d['tag_ids']??[]; unset($d['category_ids'],$d['tag_ids']);
        return DB::transaction(function () use ($request, $d, $cats, $tags): JsonResponse {
            $d['author_id']=$request->user()->id; $d['reading_minutes']=$this->readingMinutes($d['content']??'');
            if($d['status']==='published' && empty($d['published_at'])) $d['published_at']=now();
            $p=BlogPost::create($d); $p->categories()->sync($cats); $p->tags()->sync($tags);
            return response()->json(['message'=>'مقاله با موفقیت ایجاد شد.','data'=>$this->data($p->load(['author:id,name','categories','tags']))],201);
        });
    }
    public function update(Request $request,string $post): JsonResponse {
        $p=BlogPost::findOrFail($post); $d=$this->rules($request,$p); $cats=$d['category_ids']??[]; $tags=$d['tag_ids']??[]; unset($d['category_ids'],$d['tag_ids']);
        return DB::transaction(function () use ($request, $p, $d, $cats, $tags): JsonResponse {
            if(array_key_exists('content',$d)) $d['reading_minutes']=$this->readingMinutes($d['content']??'');
            if(($d['status']??$p->status)==='published' && empty($d['published_at']) && !$p->published_at) $d['published_at']=now();
            $p->update($d); if($request->has('category_ids')) $p->categories()->sync($cats); if($request->has('tag_ids')) $p->tags()->sync($tags);
            return response()->json(['message'=>'تغییرات مقاله ذخیره شد.','data'=>$this->data($p->fresh()->load(['author:id,name','categories','tags']))]);
        });
    }
    public function destroy(string $post): JsonResponse { BlogPost::findOrFail($post)->delete(); return response()->json(['message'=>'مقاله به زباله‌دان منتقل شد.']); }
    public function trash(): JsonResponse { $p=$this->query(true)->onlyTrashed()->paginate(20); return response()->json(['data'=>array_map(fn($x)=>$this->data($x),$p->items()),'meta'=>['total'=>$p->total()]]); }
    public function restore(string $post): JsonResponse { BlogPost::onlyTrashed()->findOrFail($post)->restore(); return response()->json(['message'=>'مقاله بازیابی شد.']); }
    public function categories(): JsonResponse { return response()->json(['data'=>BlogCategory::withCount('posts')->orderBy('sort_order')->orderBy('name')->get()]); }
    public function saveCategory(Request $r, ?string $category=null): JsonResponse {
        $x=$category?BlogCategory::findOrFail($category):new BlogCategory();
        $d=$r->validate(['name'=>['required','string','max:120'],'slug'=>['required','alpha_dash','max:140',$category ? Rule::unique('blog_categories','slug')->ignore($x->id) : Rule::unique('blog_categories','slug')],'description'=>['nullable','string','max:1000'],'name_en'=>['nullable','string','max:120'],'slug_en'=>['nullable','alpha_dash','max:140',$category ? Rule::unique('blog_categories','slug_en')->ignore($x->id) : Rule::unique('blog_categories','slug_en')],'description_en'=>['nullable','string','max:1000'],'is_active'=>['sometimes','boolean'],'sort_order'=>['sometimes','integer','min:0','max:9999']]);
        $x->fill($d)->save(); return response()->json(['message'=>'دسته‌بندی ذخیره شد.','data'=>$x]);
    }
    public function deleteCategory(string $category): JsonResponse { $x=BlogCategory::findOrFail($category); if($x->posts()->exists()) return response()->json(['message'=>'ابتدا مقالات این دسته‌بندی را به دسته دیگری منتقل کنید.'],422); $x->delete(); return response()->json(['message'=>'دسته‌بندی حذف شد.']); }
    public function tags(): JsonResponse { return response()->json(['data'=>BlogTag::withCount('posts')->orderBy('name')->get()]); }
    public function saveTag(Request $r, ?string $tag=null): JsonResponse {
        $x=$tag?BlogTag::findOrFail($tag):new BlogTag();
        $d=$r->validate(['name'=>['required','string','max:80'],'slug'=>['required','alpha_dash','max:100',$tag ? Rule::unique('blog_tags','slug')->ignore($x->id) : Rule::unique('blog_tags','slug')],'name_en'=>['nullable','string','max:80'],'slug_en'=>['nullable','alpha_dash','max:100',$tag ? Rule::unique('blog_tags','slug_en')->ignore($x->id) : Rule::unique('blog_tags','slug_en')]]);
        $x->fill($d)->save(); return response()->json(['message'=>'برچسب ذخیره شد.','data'=>$x]);
    }
    public function deleteTag(string $tag): JsonResponse { BlogTag::findOrFail($tag)->delete(); return response()->json(['message'=>'برچسب حذف شد.']); }
    public function upload(Request $r): JsonResponse {
        $d=$r->validate(['image'=>['required','image','mimes:jpg,jpeg,png,webp,avif','max:5120']]);
        $path=$d['image']->storePublicly('blog','public'); return response()->json(['data'=>['url'=>'/storage/'.$path,'path'=>$path]]);
    }
    public function publicCategories(Request $request): JsonResponse {
        $english = $request->query('locale') === 'en';
        $categories=BlogCategory::where('is_active',true)
            ->withCount(['posts'=>fn($q)=>$q->where('status','published')->whereNotNull('published_at')->where('published_at','<=',now())])
            ->orderBy('sort_order')->orderBy('name')->get();
        if ($english) $categories = $categories->map(function ($category) { if ($category->name_en) $category->name = $category->name_en; if ($category->slug_en) $category->slug = $category->slug_en; if ($category->description_en) $category->description = $category->description_en; return $category; });
        return response()->json(['data'=>$categories]);
    }
    public function publicIndex(Request $request): JsonResponse {
        $english = $request->query('locale') === 'en';
        $query = BlogPost::with(['author:id,name','categories:id,name,slug,name_en,slug_en','tags:id,name,slug,name_en,slug_en'])
            ->whereIn('status',['published','scheduled'])->whereNotNull('published_at')->where('published_at','<=',now());
        // Keep untranslated posts visible in English listings; localizedPost falls back to the original fields.
        $p = $query->latest('published_at')->paginate(12);
        $items = collect($p->items())->map(fn (BlogPost $post) => $this->localizedPost($post, $english))->values();
        return response()->json(['data'=>$items,'meta'=>['current_page'=>$p->currentPage(),'last_page'=>$p->lastPage(),'total'=>$p->total()]]);
    }
    private function localizedPost(BlogPost $post, bool $english): array {
        $data = $post->toArray();
        if (!$english) return $data;
        foreach (['title','slug','excerpt','content','cover_alt','seo_title','seo_description'] as $field) {
            $translated = $field . '_en';
            if (!empty($post->{$translated})) $data[$field] = $post->{$translated};
        }
        $data['categories'] = $post->categories->map(function ($category) {
            $item = $category->toArray();
            foreach (['name','slug'] as $field) if (!empty($category->{$field . '_en'})) $item[$field] = $category->{$field . '_en'};
            return $item;
        })->all();
        $data['tags'] = $post->tags->map(function ($tag) {
            $item = $tag->toArray();
            foreach (['name','slug'] as $field) if (!empty($tag->{$field . '_en'})) $item[$field] = $tag->{$field . '_en'};
            return $item;
        })->all();
        return $data;
    }
    public function publicShow(Request $request, string $slug): JsonResponse {
        $english = $request->query('locale') === 'en';
        $query = BlogPost::with(['author:id,name','categories:id,name,slug,name_en,slug_en','tags:id,name,slug,name_en,slug_en'])
            ->whereIn('status',['published','scheduled'])->where('published_at','<=',now());
        $p = $english ? $query->where('slug_en', $slug)->firstOrFail() : $query->where('slug', $slug)->firstOrFail();
        $p->increment('views_count');
        return response()->json(['data'=>$this->localizedPost($p, $english)]);
    }
}
