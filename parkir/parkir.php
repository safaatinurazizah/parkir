<?php
session_start();
$conn = new mysqli("localhost","root","","e-parkir");
if ($conn->connect_error) die("DB Error");

if(isset($_POST['api'])){

  /* LOGIN */
  if($_POST['api']=="login"){
    $u=$_POST['u']; $p=$_POST['p'];
    $q=$conn->query("SELECT * FROM users WHERE username='$u' AND password='$p'");
    echo $q->num_rows>0 ? "ok" : "no";
  }

  /* PARKIR MASUK */
  if($_POST['api']=="masuk"){
    $conn->query("INSERT INTO parkir VALUES(
      NULL,
      '{$_POST['plat']}',
      '{$_POST['jenis']}',
      NOW()
    )");
  }

  /* PARKIR DATA */
  if($_POST['api']=="parkir"){
    $d=[];
    $q=$conn->query("SELECT * FROM parkir");
    while($r=$q->fetch_assoc()) $d[]=$r;
    echo json_encode($d);
  }

  /* KELUAR */
  if($_POST['api']=="keluar"){
    $id=$_POST['id'];
    $p=$conn->query("SELECT * FROM parkir WHERE id=$id")->fetch_assoc();
    $jam=ceil((time()-strtotime($p['jam_masuk']))/3600);
    $harga=$p['jenis']=="Motor"?2000:5000;
    $total=$jam*$harga;

    $conn->query("INSERT INTO transaksi VALUES(
      NULL,'{$p['plat_nomor']}','{$p['jenis']}',
      '{$p['jam_masuk']}',NOW(),$jam,$total
    )");
    $conn->query("DELETE FROM parkir WHERE id=$id");
  }

  /* TRANSAKSI */
  if($_POST['api']=="trx"){
    $d=[];
    $q=$conn->query("SELECT * FROM transaksi ORDER BY id DESC");
    while($r=$q->fetch_assoc()) $d[]=$r;
    echo json_encode($d);
  }
  exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>E-Parkir Final</title>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
body{background:#eef1f7;font-family:'Segoe UI',sans-serif}
.hidden{display:none}

/* SIDEBAR */
.sidebar{
 position:fixed;left:0;top:0;width:240px;height:100vh;
 background:linear-gradient(180deg,#4e73df,#1f3fae);
 color:#fff;padding-top:20px
}
.sidebar h4{text-align:center;margin-bottom:30px;font-weight:700}
.sidebar a{
 display:block;color:#fff;padding:14px 20px;text-decoration:none;
 transition:.3s
}
.sidebar a:hover{background:rgba(255,255,255,.15);padding-left:30px}

/* CONTENT */
.content{margin-left:240px;padding:30px}

/* DASHBOARD CARD */
.stat-card{
 border-radius:18px;padding:22px;color:#fff;
 position:relative;overflow:hidden;
 box-shadow:0 12px 30px rgba(0,0,0,.15);
 transition:.3s
}
.stat-card:hover{transform:translateY(-10px)}
.stat-card i{
 position:absolute;right:18px;bottom:15px;
 font-size:70px;opacity:.25
}
.bg-slot{background:linear-gradient(135deg,#1cc88a,#0f9d58)}
.bg-terisi{background:linear-gradient(135deg,#36b9cc,#1b7f8c)}
.bg-kosong{background:linear-gradient(135deg,#f6c23e,#d39e00)}
.bg-uang{background:linear-gradient(135deg,#e74a3b,#c0392b)}

.card-box{
 background:#fff;border-radius:18px;padding:22px;
 box-shadow:0 10px 25px rgba(0,0,0,.08)
}

/* LOGIN */
#loginPage{
 position:fixed;inset:0;
 background:linear-gradient(135deg,#4e73df,#1f3fae);
 display:flex;align-items:center;justify-content:center
}
.login-box{
 width:360px;background:#fff;padding:35px;
 border-radius:18px;box-shadow:0 20px 45px rgba(0,0,0,.25)
}
</style>
</head>

<body>

<!-- LOGIN -->
<div id="loginPage">
 <div class="login-box text-center">
  <h4 class="mb-4 text-primary">
   <i class="fas fa-parking"></i> E-Parkir Login
  </h4>
  <input id="user" class="form-control mb-2" placeholder="Username">
  <input id="pass" type="password" class="form-control mb-3" placeholder="Password">
  <button class="btn btn-primary btn-block" onclick="login()">Login</button>
 </div>
</div>

<!-- APP -->
<div id="app" class="hidden">
<div class="sidebar">
 <h4><i class="fas fa-car"></i> E-PARKIR</h4>
 <a onclick="showPage('dashboard')"><i class="fas fa-home"></i> Dashboard</a>
 <a onclick="showPage('dataParkir')"><i class="fas fa-parking"></i> Data Parkir</a>
 <a onclick="showPage('transaksi')"><i class="fas fa-wallet"></i> Transaksi</a>
 <a onclick="logout()"><i class="fas fa-sign-out-alt"></i> Logout</a>
</div>

<div class="content">

<!-- DASHBOARD -->
<div id="dashboard">
<h4 class="mb-4 font-weight-bold">Dashboard</h4>

<div class="row">
 <div class="col-md-3"><div class="stat-card bg-slot">
  <small>Total Slot</small><h2>50</h2><i class="fas fa-th-large"></i>
 </div></div>

 <div class="col-md-3"><div class="stat-card bg-terisi">
  <small>Terisi</small><h2 id="terisi">0</h2><i class="fas fa-car"></i>
 </div></div>

 <div class="col-md-3"><div class="stat-card bg-kosong">
  <small>Kosong</small><h2 id="kosong">50</h2><i class="fas fa-road"></i>
 </div></div>

 <div class="col-md-3"><div class="stat-card bg-uang">
  <small>Pendapatan</small><h2>Rp <span id="pendapatan">0</span></h2>
  <i class="fas fa-money-bill-wave"></i>
 </div></div>
</div>

<div class="row mt-4">
 <div class="col-md-8">
  <div class="card-box">
   <h6 class="font-weight-bold mb-3">Grafik Pendapatan</h6>
   <canvas id="chart"></canvas>
  </div>
 </div>

 <div class="col-md-4">
  <div class="card-box">
   <h6 class="font-weight-bold mb-3">Transaksi Terakhir</h6>
   <table class="table table-sm">
    <tbody id="recent"></tbody>
   </table>
  </div>
 </div>
</div>
</div>

<!-- DATA PARKIR -->
<div id="dataParkir" class="hidden">
<h4 class="font-weight-bold mb-3">Data Parkir</h4>

<div class="card-box mb-3">
<div class="row">
 <div class="col-md-4">
  <input id="plat" class="form-control" placeholder="Plat Nomor">
 </div>
 <div class="col-md-4">
  <select id="jenis" class="form-control">
   <option value="Motor">Motor - Rp 2.000 </option>
   <option value="Mobil">Mobil - Rp 5.000 </option>
  </select>
 </div>
 <div class="col-md-4">
  <button class="btn btn-success btn-block" onclick="masuk()">
   <i class="fas fa-sign-in-alt"></i> Kendaraan Masuk
  </button>
 </div>
</div>
</div>

<div class="card-box">
<table class="table table-bordered">
<thead class="thead-dark">
<tr>
 <th>Plat</th>
 <th>Jenis</th>
 <th>Masuk</th>
 <th>Aksi</th>
</tr>
</thead>
<tbody id="listParkir"></tbody>
</table>
</div>
</div>

<!-- TRANSAKSI -->
<div id="transaksi" class="hidden">
<h4 class="font-weight-bold mb-3">Transaksi</h4>
<div class="card-box">
<table class="table table-bordered">
<thead class="thead-dark">
<tr>
 <th>Plat</th>
 <th>Jenis</th>
 <th>Masuk</th>
 <th>Keluar</th>
 <th>Jam</th>
 <th>Total</th>
 <th>Cetak</th>
</tr>
</thead>
<tbody id="listTransaksi"></tbody>
</table>
</div>
</div>

</div>
</div>

<script>
let parkir=JSON.parse(localStorage.getItem("parkir")||"[]");
let transaksi=JSON.parse(localStorage.getItem("trx")||"[]");
let harga={Motor:2000,Mobil:5000};
let chart;

/* LOGIN */
function login(){
 if(user.value==="admin" && pass.value==="admin"){
  localStorage.setItem("login","1");
  loginPage.style.display="none";
  app.classList.remove("hidden");
  showPage("dashboard");
  render();
 } else alert("Username atau password salah");
}
if(localStorage.getItem("login")){
 loginPage.style.display="none";
 app.classList.remove("hidden");
 showPage("dashboard");
 render();
}
function logout() {
  localStorage.removeItem("login"); // JANGAN clear semua
  location.reload();
}

/* PAGE */
function showPage(p){
 ["dashboard","dataParkir","transaksi"].forEach(x=>{
  document.getElementById(x).classList.add("hidden");
 });
 document.getElementById(p).classList.remove("hidden");
}

/* PARKIR */
function masuk(){
 if(!plat.value){alert("Plat nomor wajib diisi");return;}
 parkir.push({
  id:Date.now(),
  plat:plat.value.toUpperCase(),
  jenis:jenis.value,
  masuk:Date.now()
 });
 plat.value="";
 localStorage.setItem("parkir",JSON.stringify(parkir));
 render();
}

function keluar(id){
 let d=parkir.find(x=>x.id==id);
 let keluar=Date.now();
 let jam=Math.ceil((keluar-d.masuk)/3600000);
 let total=jam*harga[d.jenis];

 transaksi.push({
  ...d,
  keluar,
  jam,
  total
 });

 parkir=parkir.filter(x=>x.id!=id);
 localStorage.setItem("parkir",JSON.stringify(parkir));
 localStorage.setItem("trx",JSON.stringify(transaksi));
 render();
}

/* CETAK STRUK */
function cetak(i){
 let t=transaksi[i];
 let w=window.open("","","width=300");
 w.document.write(`
 <h4 style="text-align:center">E-PARKIR</h4><hr>
 <p>Plat: ${t.plat}</p>
 <p>Jenis: ${t.jenis}</p>
 <p>Masuk: ${new Date(t.masuk).toLocaleString()}</p>
 <p>Keluar: ${new Date(t.keluar).toLocaleString()}</p>
 <p>Durasi: ${t.jam} jam</p>
 <p>Total: Rp ${t.total.toLocaleString()}</p>
 <hr>
 <p style="text-align:center">Terima Kasih</p>
 `);
 w.print();
}

/* RENDER */
function render(){
 listParkir.innerHTML="";
 parkir.forEach(d=>{
  listParkir.innerHTML+=`
  <tr>
   <td>${d.plat}</td>
   <td>${d.jenis}</td>
   <td>${new Date(d.masuk).toLocaleString()}</td>
   <td>
    <button class="btn btn-danger btn-sm" onclick="keluar(${d.id})">
     <i class="fas fa-sign-out-alt"></i> Keluar
    </button>
   </td>
  </tr>`;
 });

 listTransaksi.innerHTML="";
 let uang=0;
 transaksi.forEach((t,i)=>{
  uang+=t.total;
  listTransaksi.innerHTML+=`
  <tr>
   <td>${t.plat}</td>
   <td>${t.jenis}</td>
   <td>${new Date(t.masuk).toLocaleString()}</td>
   <td>${new Date(t.keluar).toLocaleString()}</td>
   <td>${t.jam}</td>
   <td>Rp ${t.total.toLocaleString()}</td>
   <td>
    <button class="btn btn-primary btn-sm" onclick="cetak(${i})">
     <i class="fas fa-print"></i>
    </button>
   </td>
  </tr>`;
 });

 terisi.innerText=parkir.length;
 kosong.innerText=50-parkir.length;
 pendapatan.innerText=uang.toLocaleString();

 recent.innerHTML="";
 transaksi.slice(-5).reverse().forEach(t=>{
  recent.innerHTML+=`<tr><td>${t.plat}</td><td>Rp ${t.total.toLocaleString()}</td></tr>`;
 });

 let motor=transaksi.filter(x=>x.jenis=="Motor").reduce((a,b)=>a+b.total,0);
 let mobil=transaksi.filter(x=>x.jenis=="Mobil").reduce((a,b)=>a+b.total,0);

 if(chart) chart.destroy();
 chart=new Chart(document.getElementById("chart"),{
  type:"bar",
  data:{
   labels:["Motor","Mobil"],
   datasets:[{
    data:[motor,mobil],
    backgroundColor:["#1cc88a","#36b9cc"]
   }]
  },
  options: {
  responsive: true,
  animation: {
    duration: 1500, // lama animasi (ms)
    easing: 'easeOutQuart'
  },
  plugins: {
    legend: { display: true }
  },
  scales: {
    y: {
      beginAtZero: true,
      ticks: {
        callback: function(value) {
          return "Rp " + value.toLocaleString();
        }
      }
    }
  }
}

 });
}
</script>

</body>
</html>
