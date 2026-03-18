Part 1 — Debug & Review 
Below is a simplified controller currently used in production.
class LeadController extends Controller
{
   public function index()
   {
       $leads = DB::table('leads')->get();

       foreach ($leads as $lead) {
           $lead->user = DB::table('users')
               ->where('id', $lead->assigned_user_id)
               ->first();
       }

       return response()->json($leads);
   }
}

1.What performance problem exists in this code?
This code has an N+1 query problem. It first fetches all leads, then runs an additional query per lead to fetch the assigned user, which becomes extremely slow as data grows.

2.How would you fix it in Laravel?
$leads = Lead::with('user')->get();
This reduces queries from N+1 to just 2

3.If the table grows to 1M leads, what database changes would you consider?
If table grows to 1M leads, we can add indexes on assigned_user_id and frequently filtered fields
then we can use pagination instead of loading all records and consider database partitioning or sharding
then optimize queries with proper joins and selective columns.

Part 2 — Data Modeling
Schema Design
lead_notes
----------
id (PK)
lead_id (FK)
user_id (FK)
note (TEXT)
created_at (INDEX)
updated_at

Indexes
lead_id (for fast lookup per lead)
created_at (for sorting latest notes)
Composite index: (lead_id, created_at DESC)

Laravel Migration
Schema::create('lead_notes', function (Blueprint $table) {
    $table->id();
    $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->text('note');
    $table->timestamps();

    $table->index(['lead_id', 'created_at']);
});

Efficient query for latest note per lead
SELECT *
FROM lead_notes ln
Lead::with(['notes' => function ($q) {
    $q->latest()->limit(1);
}])->get();

Part 3 — Feature Implementation
Model
class LeadNote extends Model
{
    protected $fillable = ['lead_id', 'user_id', 'note'];

    public function lead() {
        return $this->belongsTo(Lead::class);
    }

    public function user() {
        return $this->belongsTo(User::class);
    }
}

Controller
public function store(Request $request, Lead $lead)
{
    $validated = $request->validate([
        'note' => 'required|string'
    ]);

    $note = $lead->notes()->create([
        'note' => $validated['note'],
        'user_id' => Auth::id(),
    ]);

    return response()->json($note, 201);
}

Route
Route::post('/leads/{lead}/notes', [LeadNoteController::class, 'store']);

Part 4 — Engineering Thinking

-What to improve at scale (500k leads, 50 reps)?
Add pagination + filtering + search (Elasticsearch or full-text search)
Introduce caching (Redis) for frequently accessed leads
Queue background jobs (notifications, imports)
Optimize DB with indexing and query profiling

-Where AI can help?
Auto-generate lead summaries from notes
Predict lead conversion likelihood
Suggest next actions for sales reps
Extract insights from call transcripts or notes

