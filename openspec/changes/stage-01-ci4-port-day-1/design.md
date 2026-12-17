## Context

CI3 lives at the repo root (`index.php`, `application/`, `system/`). CI4 puts the web root in `public/` and code in `app/`, so the two don't collide. The CI3 code was reviewed on Dec 16: 12 controllers, 11 models, about 3,700 lines, plus AdminLTE views.

## Decisions

1. **Starter in a temp folder, copied in** (`composer create-project codeigniter4/appstarter /tmp/ci4`), because `create-project` wants an empty folder.
2. **Explicit routes only.** CI3 auto routing exposed every public method (`password_hash`, `upload_image`, `currency`). In CI4, list each route; use `$routes->match(['GET','POST'], ...)` for pages whose form posts back to the same URL (most CI3 forms have an empty `action`).
3. **Checks move from constructors to filters.** CI4 controllers can't redirect from a constructor, and `redirect()` no longer exits; it returns a response you must `return`.
4. **Models stay plain classes with the CI3 method names** (`getBrandData`, `create`, `update`, `remove`) using `$this->db = db_connect()`. Extending `CodeIgniter\Model` would clash with its own `update()`/`delete()` signatures. Converting them to real CI4 Models is an optional exercise.
5. **`groups` is a reserved word in MySQL 8**: the query builder quotes it, raw SQL must use `` `groups` ``.
6. **CSRF:** turn on the global `csrf` filter, keep `csrf_test_name`, set `$regenerate = false` so the token in the page's meta tag stays valid for AJAX calls (the CI3 header script already adds it to every POST).

## CI3 → CI4 cheat sheet

| CI3 | CI4 |
|---|---|
| `$this->load->model('model_brands')` | `$this->brands = new \App\Models\Model_brands();` (or a `use` statement) |
| `$this->input->post('x')` | `$this->request->getPost('x')` |
| `$this->session->userdata('id')` / `set_userdata` | `session()->get('id')` / `session()->set([...])` |
| `$this->session->set_flashdata` / `flashdata` | `session()->setFlashdata` / `session()->getFlashdata` |
| `$this->session->sess_regenerate(TRUE)` | `session()->regenerate(true)` |
| `redirect('dashboard', 'refresh')` | `return redirect()->to('dashboard');` |
| `$this->load->view('x', $data)` | `return view('x', $data);` |
| `$this->form_validation->set_rules(...)` + `run()` | `if (! $this->validate([...])) { ... }` (rules use the same pipe syntax; `trim` is not a rule, trim the input yourself) |
| `form_error('f')` / `validation_errors()` | `validation_show_error('f')` / `validation_list_errors()` |
| `html_escape($x)` | `esc($x)` |
| `$this->security->get_csrf_token_name()` / `get_csrf_hash()` | `csrf_token()` / `csrf_hash()` |
| `$this->db->query($sql, $b)->result_array()` / `row_array()` / `num_rows()` | `->getResultArray()` / `->getRowArray()` / `->getNumRows()` |
| `$this->db->where('id',$id); $this->db->update('t',$d)` | `$this->db->table('t')->where('id',$id)->update($d)` |
| `$this->db->insert('t',$d)` / `insert_id()` | `$this->db->table('t')->insert($d)` / `$this->db->insertID()` |
| `echo json_encode($r)` | `return $this->response->setJSON($r);` |

## Request flow after day 1

```mermaid
sequenceDiagram
    participant B as Browser
    participant F as Filters (csrf → auth → permission:viewBrand)
    participant C as Brands controller
    participant M as Model_brands
    participant DB as MySQL stock
    B->>F: GET /brands
    alt not signed in
        F-->>B: redirect /auth/login
    else missing viewBrand
        F-->>B: redirect /dashboard
    else ok
        F->>C: index()
        C->>M: getBrandData()
        M->>DB: SELECT * FROM brands
        C-->>B: view('brands/index') in layouts/main
    end
```
