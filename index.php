<?php
include('header.php');
include('kb.php');
require 'db.php';

// XSS se bachne ke liye chhota helper function
function e($s){ return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }
$rows = []; // sabhi rows yahan collect karenge (branch, staff, customer)
//  Branch rows 
// branch table se id, city, country le rahe hain 
$brRes = mysqli_query($connection, "SELECT id, city, country FROM branch ORDER BY id DESC");
while ($br = mysqli_fetch_assoc($brRes)) {
// har branch ke liye ek common row structure banate hain
$rows[] = [
    'type'      => 'branch',
    'id'        => (int)$br['id'],
    'title'     => $br['city'],
    'branchLbl' => $br['city'] . ' - ' . $br['country'],
    'image'     => '', // branch ke paas image nahi hai isliye khali
  ];
}

// Staff rows
// staff ko left join se branch info ke saath le rahe hain
$sq = "SELECT s.id, s.name, s.designation, s.image_path,
              b.city AS branch_city, b.country AS branch_country
       FROM staff s
       LEFT JOIN branch b ON s.branch_id = b.id
       ORDER BY s.id DESC";
$sr = mysqli_query($connection, $sq);
while ($s = mysqli_fetch_assoc($sr)) {
  // agar branch available hai to label banao warna 'Unassigned' dikhana
  $branchLabel = ($s['branch_city'] && $s['branch_country'])
    ? ($s['branch_city'] . ' - ' . $s['branch_country'])
    : 'Unassigned';
  $rows[] = [
    'type'      => 'staff',
    'id'        => (int)$s['id'],
    'title'     => $s['name'],
    'branchLbl' => $branchLabel,
    'image'     => $s['image_path'] ?? '',
  ];
}

// Customers le rahe hain (hover ke liye sab fields embed) 
$cRes = $mysqli->query("SELECT id, customer_name, company_name, address, gst_number, mobile, description, note, created_at, image_path FROM customers ORDER BY id ASC");
while ($c = $cRes->fetch_assoc()) {
  $rows[] = [
    'type'      => 'customer',
    'id'        => (int)$c['id'],
    'title'     => $c['customer_name'],
    'branchLbl' => '—',
    'image'     => $c['image_path'] ?? '',
    'cust'      => [
      'company_name' => $c['company_name'],
      'address'      => $c['address'],
      'gst_number'   => $c['gst_number'],
      'mobile'       => $c['mobile'],
      'description'  => $c['description'],
      'note'         => $c['note'],
      'created_at'   => $c['created_at'],
      'image_path'   => $c['image_path'] ?? '',
    ],
  ];
}

//  Sort karna: Branch, Staff, Customer; phir id desc 
$typeOrder = ['branch'=>1, 'staff'=>2, 'customer'=>3];
usort($rows, function($a,$b) use($typeOrder){
  $ta = $typeOrder[$a['type']] ?? 99;
  $tb = $typeOrder[$b['type']] ?? 99;
  // agar same type hai to id ke hisaab se (descending), warna type order
  return $ta === $tb ? ($b['id'] <=> $a['id']) : ($ta <=> $tb);
});
?>

<h2>Unified Management</h2>

<div class="mb-3 d-flex flex-wrap gap-2">
  <!-- modal kholne wale buttons -->
  <button class="btn btn-info text-white" data-bs-toggle="modal" data-bs-target="#customerModal">Add Customer</button>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addBranchModal">Add Branch</button>
  <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addStaffModal">Add Staff</button>
</div>

<style>
  /* chhote CSS rules */
  .badge-branch { background:#0d6efd; }
  .badge-staff  { background:#198754; }
  .badge-cust   { background:#6f42c1; }
  .img-thumb    { width:60px; height:60px; object-fit:cover; border-radius:6px; }

  .cust-hover { cursor:pointer; color:#0d6efd; text-decoration: underline dotted; }
  .cust-hover:hover { text-decoration: underline; }
  .title-cell .title-sub { color:#6c757d; font-size:12px; line-height:1.1; margin-top:2px; }

  /* floating info card ke liye styling */
  .info-card {
    position: fixed; z-index: 3000; width: 320px;
    background:#fff; border:1px solid #e5e7eb; border-radius:10px;
    box-shadow:0 10px 25px rgba(0,0,0,.15);
  }
  .info-card .header { padding:12px 14px; border-bottom:1px solid #eee; font-weight:700; }
  .info-card .tabs { display:flex; gap:14px; padding:8px 14px 0; }
  .info-card .tab { cursor:pointer; font-weight:600; color:#6b7280; }
  .info-card .tab.active { color:#10bfa5; }
  .info-card .underline { height:2px; background:#10bfa5; width:40px; margin-left:14px; }
  .info-card .body { padding:10px 14px 14px; font-size:14px; color:#333; }
  .info-row { margin-bottom:8px; }
  .info-row b { display:block; color:#111; }
  .info-footer { padding:10px 14px 14px; }
  .info-footer .btn { width:100%; background:#9be4da; border:none; color:#004d46; }
  .info-footer .btn:hover { background:#87d8cd; }
</style>

<div class="table-responsive">
  <!-- EK TABLE sabke liye -->
  <table class="table table-bordered align-middle" id="mainTable">
    <thead class="table-dark">
      <tr>
        <th style="width:70px;">ID</th>
        <th style="width:100px;">Type</th>
        <th>Title</th>
        <th>Branch</th>
        <th style="width:90px;">Image</th>
        <th style="width:180px;">Actions</th>
      </tr>
    </thead>
    <tbody id="rowsBody">
      <?php foreach ($rows as $r): ?>
        <tr class="data-row" data-type="<?= e($r['type']) ?>" data-id="<?= (int)$r['id'] ?>">
          <!-- ID ko 4 digits me pad kar rahe hain -->
          <td><?= str_pad($r['id'], 4, '0', STR_PAD_LEFT) ?></td>
          <td>
            <!-- type ke hisaab se badge dikhayenge -->
            <?php if ($r['type'] === 'branch'): ?>
              <span class="badge badge-branch">Branch</span>
            <?php elseif ($r['type'] === 'staff'): ?>
              <span class="badge badge-staff">Staff</span>
            <?php else: ?>
              <span class="badge badge-cust">Customer</span>
            <?php endif; ?>
          </td>
          <td>
            <div class="title-cell">
              <?php if ($r['type'] === 'customer'):
                // customer ke liye hover me dikhane wala data-data attributes me embed kar rahe hain
                $c = $r['cust'] ?? [];
              ?>
                <a href="javascript:void(0)"
                   class="cust-hover"
                   data-id="<?= (int)$r['id'] ?>"
                   data-name="<?= e($r['title']) ?>"
                   data-company="<?= e($c['company_name'] ?? '') ?>"
                   data-address="<?= e($c['address'] ?? '') ?>"
                   data-gst="<?= e($c['gst_number'] ?? '') ?>"
                   data-mobile="<?= e($c['mobile'] ?? '') ?>"
                   data-desc="<?= e($c['description'] ?? '') ?>"
                   data-note="<?= e($c['note'] ?? '') ?>"
                   data-created="<?= e($c['created_at'] ?? '') ?>"
                   data-image="<?= e($c['image_path'] ?? '') ?>"
                ><?= e($r['title']) ?></a>
                <?php if (!empty($c['gst_number'])): ?>
                  <div class="title-sub">GST: <?= e($c['gst_number']) ?></div>
                <?php endif; ?>
              <?php else: ?>
                <?= e($r['title']) ?>
              <?php endif; ?>
            </div>
          </td>
          <td><?= e($r['branchLbl']) ?></td>
          <td>
            <!-- staff ya customer image thumb dikhayenge agar hai -->
            <?php if ($r['type'] === 'staff' && !empty($r['image'])): ?>
              <img src="<?= e($r['image']) ?>" class="img-thumb" alt="Staff">
            <?php elseif ($r['type'] === 'customer' && !empty($r['image'])): ?>
              <img src="<?= e($r['image']) ?>" class="img-thumb" alt="Customer">
            <?php else: ?>
              — <!-- image na ho to dash -->
            <?php endif; ?>
          </td>
          <td>
            <!-- type ke hisaab se actions -->
            <?php if ($r['type'] === 'branch'): ?>
              <a href="update.php?type=branch&id=<?= (int)$r['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
              <a href="delete.php?type=branch&id=<?= (int)$r['id'] ?>" class="btn btn-danger btn-sm"
                 onclick="return confirm('Delete this branch?')">Delete</a>
            <?php elseif ($r['type'] === 'staff'): ?>
              <a href="update.php?type=staff&id=<?= (int)$r['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
              <a href="delete.php?type=staff&id=<?= (int)$r['id'] ?>" class="btn btn-danger btn-sm"
                 onclick="return confirm('Delete this staff?')">Delete</a>
            <?php else: ?>
              <!-- customer ke liye JS-driven buttons -->
              <button class="btn btn-warning btn-sm btn-c-edit">Edit</button>
              <button class="btn btn-danger btn-sm btn-c-del">Delete</button>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<!-- ---------------- Customer Modal (Add / Edit) ---------------- -->
<div class="modal fade" id="customerModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" id="customerForm" enctype="multipart/form-data">
      <div class="modal-header">
        <h5 class="modal-title" id="customerModalTitle">Add Customer</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <!-- hidden id field - edit ke waqt populate karenge -->
        <input type="hidden" name="id" id="custId">
        <div class="mb-2"><label class="form-label">Customer Name</label>
          <input class="form-control" name="customer_name" id="customer_name" required></div>
        <div class="mb-2"><label class="form-label">Company Name</label>
          <input class="form-control" name="company_name" id="company_name" required></div>
        <div class="mb-2"><label class="form-label">Address</label>
          <textarea class="form-control" name="address" id="address" rows="2" required></textarea></div>
        <div class="mb-2"><label class="form-label">GST Number</label>
          <input class="form-control" name="gst_number" id="gst_number"></div>
        <div class="mb-2"><label class="form-label">Mobile Number</label>
          <input class="form-control" name="mobile" id="mobile" required></div>
        <div class="mb-2"><label class="form-label">Description</label>
          <textarea class="form-control" name="description" id="description" rows="2"></textarea></div>
        <div class="mb-2"><label class="form-label">Note</label>
          <textarea class="form-control" name="note" id="note" rows="2"></textarea></div>
        <div class="mb-2">
          <label class="form-label">Upload/Replace Image</label>
          <input type="file" name="image" id="customer_image" class="form-control" accept="image/*">
          <div id="customerImagePreview" class="mt-2"></div> <!-- current image preview yahan show hoga -->
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal" type="button">Cancel</button>
        <button class="btn btn-primary" type="submit" id="saveBtn">Save</button>
      </div>
    </form>
  </div>
</div>

<!-- ---------------- Add Branch Modal ---------------- -->
<div class="modal fade" id="addBranchModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="addBranchForm" action="add_branch.php" method="POST">
        <div class="modal-header">
          <h5 class="modal-title">Add Branch</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Country</label>
            <!-- country select - change par cities load hongi -->
            <select name="country" id="branchCountrySelect" class="form-control" required>
              <option value="" disabled selected>Select country</option>
              <option value="India">India</option><option value="USA">USA</option><option value="United Kingdom">United Kingdom</option>
              <option value="Canada">Canada</option><option value="Australia">Australia</option><option value="Germany">Germany</option>
              <option value="France">France</option><option value="Italy">Italy</option><option value="Japan">Japan</option>
              <option value="China">China</option><option value="Brazil">Brazil</option><option value="Spain">Spain</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Cities (pick 1 or 2)</label>
            <!-- get_cities.php se options dynamically load honge -->
            <select class="form-control" id="branchCitySelect" name="city[]" multiple size="8"></select>
            <small class="text-muted">Select up to two cities from the chosen country.</small>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" name="save_branch" class="btn btn-primary">Save Branch</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ---------------- Add Staff Modal ---------------- -->
<div class="modal fade" id="addStaffModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="addStaffForm" action="add_staff.php" method="POST" enctype="multipart/form-data">
        <div class="modal-header">
          <h5 class="modal-title">Add Staff</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3"><label class="form-label">Name</label>
            <input type="text" name="name" class="form-control" required></div>
          <div class="mb-3"><label class="form-label">Designation</label>
            <input type="text" name="designation" class="form-control" required></div>
          <div class="mb-3"><label class="form-label">Country (select one or more)</label>
            <!-- staff ke liye multiple country select -->
            <select name="country[]" id="staffCountrySelect" multiple size="8" class="form-control">
              <option value="India">India</option><option value="USA">USA</option><option value="United Kingdom">United Kingdom</option>
              <option value="Canada">Canada</option><option value="Australia">Australia</option><option value="Germany">Germany</option>
              <option value="France">France</option><option value="Italy">Italy</option><option value="Japan">Japan</option>
              <option value="China">China</option><option value="Brazil">Brazil</option><option value="Spain">Spain</option>
            </select>
          </div>
          <div class="mb-3"><label class="form-label">City (from selected countries)</label>
            <!-- staffCitySelect me get_cities.php se loaded options aayenge -->
            <select name="city[]" id="staffCitySelect" multiple size="10" class="form-control"></select>
            <small class="text-muted">Pick one or two cities; we’ll link to the matching branch.</small>
          </div>
          <div class="mb-3"><label class="form-label">Upload Image</label>
            <input type="file" name="image" class="form-control" accept="image/*" required></div>
        </div>
        <div class="modal-footer">
          <button type="submit" name="save_staff" class="btn btn-success">Save Staff</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Bootstrap JS bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// ---------------- Helper functions (JS) ----------------
// selectedOptions se values nikalne wala helper
function getSelectedValues(el){ return Array.from(el.selectedOptions).map(o=>o.value); }

// ensure kare ki koi user 2 se zyada cities na select kare
function enforceMaxTwo(el){
  const vals = getSelectedValues(el);
  if (vals.length > 2) {
    let kept=0; for (const opt of el.options) if (opt.selected) { if (kept<2) kept++; else opt.selected=false; }
    alert('Please select no more than two cities.');
  }
}

// selected countries ke liye get_cities.php ko POST karke target select box fill kare
function loadCitiesForCountries(countries, target){
  target.innerHTML = ''; if (!countries || !countries.length) return;
  const fd = new FormData(); countries.forEach(c => fd.append('countries[]', c));
  fetch('get_cities.php', { method:'POST', body:fd })
    .then(r=>r.text()).then(html=> target.innerHTML = html)
    .catch(()=> target.innerHTML = "<option value=''>Error loading cities</option>");
}

// ---------------- Customer modal submit (api.php ke saath) ----------------
const customerForm = document.getElementById('customerForm');
const customerTitle = document.getElementById('customerModalTitle');
// Add Customer button pe click hone par modal reset kar denge
document.querySelector('[data-bs-target="#customerModal"]').addEventListener('click', ()=>{
  customerForm.reset();
  document.getElementById('custId').value='';
  customerTitle.textContent='Add Customer';
  document.getElementById('customerImagePreview').innerHTML = '';
});

// modal form submit - FormData me image include karke api.php ko bhejte hain
customerForm.addEventListener('submit', async (e)=>{
  e.preventDefault();
  try {
    const fd = new FormData(customerForm);
    fd.append('action', fd.get('id') ? 'update' : 'add'); // agar id hai to update warna add
    const res = await fetch('api.php', { method:'POST', body:fd });
    if (!res.ok) throw new Error('api.php missing or server error');
    const json = await res.json();
    if (json.ok) location.reload(); else alert(json.error || 'Error');
  } catch(err) {
    alert('Save failed. Ensure api.php is in this folder. ' + err.message);
  }
});

//  Customer Edit/Delete actions (table se) 
const tbody = document.getElementById('rowsBody');
tbody.addEventListener('click', async (e)=>{
  const tr = e.target.closest('tr.data-row'); if (!tr) return;
  const type = tr.dataset.type, id = tr.dataset.id;

  // Edit button (customer) — pehle API se data lene ki koshish, fallback me embedded data use
  if (type === 'customer' && e.target.closest('.btn-c-edit')) {
    const link = tr.querySelector('.cust-hover');
    const fallback = {
      id,
      customer_name: link?.dataset.name || '',
      company_name: link?.dataset.company || '',
      address: link?.dataset.address || '',
      gst_number: link?.dataset.gst || '',
      mobile: link?.dataset.mobile || '',
      description: link?.dataset.desc || '',
      note: link?.dataset.note || '',
      image_path: link?.dataset.image || ''
    };

    let c = null;
    try {
      // api.php?action=show&id=... se fresh data lene ki koshish
      const res = await fetch('api.php?action=show&id='+encodeURIComponent(id));
      if (!res.ok) throw new Error('api.php not found');
      const json = await res.json();
      if (!json.ok) throw new Error(json.error || 'API error');
      c = json.data;
    } catch(err) {
      c = fallback; // agar API fail ho to fallback use karo
    }

    // modal fields fill karke show karo
    document.getElementById('custId').value = c.id || id;
    document.getElementById('customer_name').value = c.customer_name || '';
    document.getElementById('company_name').value = c.company_name || '';
    document.getElementById('address').value = c.address || '';
    document.getElementById('gst_number').value = c.gst_number || '';
    document.getElementById('mobile').value = c.mobile || '';
    document.getElementById('description').value = c.description || '';
    document.getElementById('note').value = c.note || '';
    document.getElementById('customerModalTitle').textContent = 'Edit Customer';

    const preview = document.getElementById('customerImagePreview');
    preview.innerHTML = (c.image_path)
      ? `<div class="mt-2">Current: <img src="${c.image_path}" width="80" height="80" style="object-fit:cover;border-radius:6px;"></div>`
      : '';

    new bootstrap.Modal(document.getElementById('customerModal')).show();
  }

  // Delete button (customer) — api.php ko POST karke delete request bhej rahe hain
  if (type === 'customer' && e.target.closest('.btn-c-del')) {
    if (!confirm('Delete this customer?')) return;
    try {
      const fd = new FormData(); fd.append('action','delete'); fd.append('id', id);
      const res = await fetch('api.php', { method:'POST', body:fd });
      if (!res.ok) throw new Error('api.php missing or server error');
      const json = await res.json(); if (json.ok) location.reload(); else alert(json.error || 'Error');
    } catch(err) {
      alert('Delete failed. Ensure api.php is in this folder. ' + err.message);
    }
  }
});

//  Floating info card (hover pe)
// HTML escaping ka chhota helper
let activeCard = null, hideTimer = null;
function escapeHtml(s){ return (s ?? '').toString().replace(/[&<>"']/g, m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m])); }

// info card ka inner HTML banane wala function
function buildInfoCardHtml(d){
  return `
    <div class="header">${escapeHtml(d.name)}</div>
    <div class="tabs">
      <div class="tab active" data-tab="info">Info</div>
      <div class="tab" data-tab="note">Note</div>
    </div>
    <div class="underline"></div>
    <div class="body" data-panel="info">
      <div class="info-row"><b>Company Name:</b> ${escapeHtml(d.company)}</div>
      <div class="info-row"><b>Company Address:</b> ${escapeHtml(d.address)}</div>
      <div class="info-row"><b>GST Number:</b> ${escapeHtml(d.gst || '-')}</div>
      <div class="info-row"><b>Mobile Number:</b> ${escapeHtml(d.mobile)}</div>
      <div class="info-row"><b>Created On:</b> ${escapeHtml(d.created)}</div>
    </div>
    <div class="body d-none" data-panel="note">
      <div class="info-row"><b>Description:</b> ${escapeHtml(d.desc || '-')}</div>
      <div class="info-row"><b>Note:</b> ${escapeHtml(d.note || '-')}</div>
    </div>
    <div class="info-footer">
      <a class="btn btn-sm" href="View_costumer.php?id=${encodeURIComponent(d.id)}">View Customer</a>
    </div>
  `;
}

// info card close karne wala helper
function closeInfoCard(){ if (activeCard){ activeCard.remove(); activeCard = null; } }
function scheduleHide(){ clearTimeout(hideTimer); hideTimer = setTimeout(()=>{ if (activeCard && !activeCard.matches(':hover')) closeInfoCard(); }, 200); }
function cancelHide(){ clearTimeout(hideTimer); }

// card ko anchor ke paas position karne ka function
function positionCard(anchorEl){
  const rect = anchorEl.getBoundingClientRect();
  const cardRect = activeCard.getBoundingClientRect();
  // pehle card ko anchor ke upar rakhne ki koshish, agar jagah na ho to neeche rakh do
  let top = rect.top + window.scrollY - cardRect.height - 10;
  let left = rect.left + window.scrollX - (cardRect.width/2) + (rect.width/2);
  if (top < window.scrollY + 10) top = rect.bottom + window.scrollY + 10;
  if (left < 10) left = 10;
  const maxLeft = window.scrollX + window.innerWidth - cardRect.width - 10;
  if (left > maxLeft) left = maxLeft;
  activeCard.style.top = top + 'px';
  activeCard.style.left = left + 'px';
}

// link par hover hone par info card banake dikhana
function showInfoCardNear(link){
  cancelHide();
  // agar same id ka card already open hai to sirf position update karo
  if (activeCard && activeCard.dataset.forId === link.dataset.id) { positionCard(link); return; }
  closeInfoCard();

  // data attributes se object banao
  const d = {
    id: link.dataset.id,
    name: link.dataset.name,
    company: link.dataset.company,
    address: link.dataset.address,
    gst: link.dataset.gst,
    mobile: link.dataset.mobile,
    desc: link.dataset.desc,
    note: link.dataset.note,
    created: link.dataset.created
  };

  // new card create karo aur body me HTML daal do
  activeCard = document.createElement('div');
  activeCard.className = 'info-card';
  activeCard.dataset.forId = link.dataset.id;
  activeCard.innerHTML = buildInfoCardHtml(d);
  document.body.appendChild(activeCard);

  // agar cursor card par hai to hide na karna aur tabs switch enable karna
  activeCard.addEventListener('mouseenter', cancelHide);
  activeCard.addEventListener('mouseleave', scheduleHide);
  activeCard.querySelectorAll('.tab').forEach(tab=>{
    tab.addEventListener('click', ()=>{
      activeCard.querySelectorAll('.tab').forEach(t=>t.classList.remove('active'));
      tab.classList.add('active');
      activeCard.querySelectorAll('.body').forEach(b=>b.classList.add('d-none'));
      activeCard.querySelector(`.body[data-panel="${tab.dataset.tab}"]`).classList.remove('d-none');
    });
  });
  // Escape key se card close karna
  document.addEventListener('keydown', (e)=>{ if (e.key==='Escape') closeInfoCard(); }, { once:true });
  positionCard(link);
}

// mouseover/mouseout se hover behavior handle kar rahe hain
document.addEventListener('mouseover', (e)=>{
  const link = e.target.closest('.cust-hover');
  if (link) showInfoCardNear(link);
});
document.addEventListener('mouseout', (e)=>{
  if (e.target.closest('.cust-hover')) scheduleHide();
});

// Branch/Staff modals: cities loader + max 2 rule
document.addEventListener('DOMContentLoaded', function () {
  const branchCountrySelect = document.getElementById('branchCountrySelect');
  const branchCitySelect = document.getElementById('branchCitySelect');
  const addBranchForm = document.getElementById('addBranchForm');
  // branch country change hone par cities load karo
  branchCountrySelect?.addEventListener('change', ()=> loadCitiesForCountries([branchCountrySelect.value], branchCitySelect));
  branchCitySelect?.addEventListener('change', ()=> enforceMaxTwo(branchCitySelect));
  addBranchForm?.addEventListener('submit', (e)=>{
    const c = getSelectedValues(branchCitySelect).length;
    if (c===0 || c>2){ e.preventDefault(); alert('Please select 1 or 2 cities for the branch.'); }
  });

  const staffCountrySelect = document.getElementById('staffCountrySelect');
  const staffCitySelect = document.getElementById('staffCitySelect');
  const addStaffForm = document.getElementById('addStaffForm');
  // staff ke liye selected countries ke hisaab se cities load karo
  staffCountrySelect?.addEventListener('change', ()=> {
    const countries = getSelectedValues(staffCountrySelect);
    loadCitiesForCountries(countries, staffCitySelect);
  });
  staffCitySelect?.addEventListener('change', ()=> enforceMaxTwo(staffCitySelect));
  addStaffForm?.addEventListener('submit', (e)=>{
    const c = getSelectedValues(staffCitySelect).length;
    if (c===0 || c>2){ e.preventDefault(); alert('Please select 1 or 2 cities for staff.'); }
  });
});
</script>

<?php include('footer.php'); ?>
