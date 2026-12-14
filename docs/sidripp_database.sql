-- skema lengkap, data uji, dan kueri utama proyek si-dripp (postgresql / supabase)
-- file: docs/sidripp_database.sql

-- [REQ 1 & 2: Tabel Master Pengguna + PK, UNIQUE, NOT NULL]
create table if not exists users (
    id_user serial primary key,
    nama varchar(100) not null,
    jenis_kelamin varchar(15) not null,
    username varchar(50) not null unique,
    password varchar(255) not null,
    role varchar(20) not null,
    email varchar(100) not null unique,
    no_telp varchar(20)
);

-- [REQ 1 & 2: Tabel Master Kategori Produk + PK, NOT NULL]
create table if not exists category (
    id_category serial primary key,
    nama_category varchar(50) not null
);

-- [REQ 1 & 2: Tabel Master Produk + PK, FK, CHECK, DEFAULT]
create table if not exists products (
    id_product varchar(20) primary key,
    nama_barang varchar(150) not null,
    harga_beli integer not null,
    harga_jual integer not null,
    stok_aktual integer not null default 0 check (stok_aktual >= 0),
    categoryid_category integer references category(id_category) on delete cascade
);

-- [REQ 1 & 2: Tabel Master Mitra PT / Pelanggan + PK, UNIQUE, Nullable NIK]
create table if not exists customers (
    id_customer serial primary key,
    nama_pt varchar(100) not null unique,
    nama_pj varchar(100) not null,
    nik_pj varchar(20),
    no_telp varchar(20) not null,
    alamat_toko text not null,
    created_at timestamp default current_timestamp
);

-- [REQ 1 & 2: Tabel Transaksi POS & Piutang + PK, 2 FK, 2 CHECK, DEFAULT]
create table if not exists transactions (
    id_transaksi varchar(30) primary key,
    waktu_transaksi timestamp default current_timestamp,
    total_harga integer not null,
    userid_user integer references users(id_user),
    nama_pelanggan varchar(100),
    kontak_pelanggan varchar(20),
    status_pembayaran smallint not null,
    jatuh_tempo date,
    diskon integer default 0,
    customerid_customer integer references customers(id_customer) on delete set null,
    ongkir integer not null default 0 check (ongkir >= 0),
    sumber_transaksi varchar(30) not null default 'Umum' check (sumber_transaksi in ('Umum', 'Shopee'))
);

-- [REQ 1 & 2: Tabel Relasi M:N Detail Transaksi + PK, 2 FK CASCADE]
create table if not exists transaction_details (
    id_detail serial primary key,
    kuantitas integer not null,
    subtotal_harga integer not null,
    transactionsid_transaksi varchar(30) references transactions(id_transaksi) on delete cascade,
    productsid_product varchar(20) references products(id_product) on delete cascade
);

-- [REQ 1 & 2: Tabel Batch Barang Masuk FEFO + PK, 2 FK, CHECK, DEFAULT]
create table if not exists restocks (
    id_restock serial primary key,
    waktu_masuk timestamp default current_timestamp,
    nama_vendor varchar(100) not null,
    kuantitas integer not null,
    productsid_product varchar(20) references products(id_product) on delete cascade,
    userid_user integer references users(id_user),
    kode_batch varchar(40),
    expired_date date,
    sisa_stok_batch integer not null default 0 check (sisa_stok_batch >= 0),
    status_batch varchar(20) default 'aktif'
);

-- [REQ 1 & 2: Tabel Pencatatan Barang Defect + PK, 2 FK]
create table if not exists defects (
    id_defect serial primary key,
    waktu_lapor timestamp default current_timestamp,
    kuantitas integer not null,
    keterangan_rusak varchar(255),
    productsid_product varchar(20) references products(id_product) on delete cascade,
    userid_user integer references users(id_user)
);

-- [REQ 1 & 2: Tabel Audit Stock Opname + PK, 2 FK]
create table if not exists stock_opname (
    id_opname serial primary key,
    waktu_opname timestamp default current_timestamp,
    stok_sistem integer not null,
    stok_fisik integer not null,
    selisih integer,
    status_validasi varchar(255) not null,
    userid_user integer references users(id_user),
    productsid_product varchar(20) references products(id_product) on delete cascade
);

-- [REQ 4: View Laporan Penjualan Multi-Table]
create or replace view v_laporan_penjualan as 
select
    t.waktu_transaksi,
    t.id_transaksi,
    p.nama_barang,
    td.kuantitas,
    td.subtotal_harga,
    u.nama as kasir
from transaction_details td
join transactions t on td.transactionsid_transaksi = t.id_transaksi
join products p on td.productsid_product = p.id_product
join users u on t.userid_user = u.id_user;

-- [REQ 4: Function Trigger Potong Stok Agregat & Batch FEFO]
create or replace function kurangi_stok_otomatis()
returns trigger as $$
declare
    sisa_potong integer := new.kuantitas;
    rec_batch record;
    potong_batch integer;
begin
    update products
    set stok_aktual = stok_aktual - new.kuantitas
    where id_product = new.productsid_product;

    for rec_batch in
        select id_restock, sisa_stok_batch
        from restocks
        where productsid_product = new.productsid_product
          and sisa_stok_batch > 0
          and coalesce(status_batch, 'aktif') = 'aktif'
          and (expired_date is null or expired_date >= current_date)
        order by expired_date asc nulls last, waktu_masuk asc, id_restock asc
        for update
    loop
        exit when sisa_potong <= 0;

        potong_batch := least(sisa_potong, rec_batch.sisa_stok_batch);

        update restocks
        set sisa_stok_batch = sisa_stok_batch - potong_batch,
            status_batch = case
                when (sisa_stok_batch - potong_batch) <= 0 then 'habis'
                else 'aktif'
            end
        where id_restock = rec_batch.id_restock;

        sisa_potong := sisa_potong - potong_batch;
    end loop;

    return new;
end;
$$ language plpgsql;

-- [REQ 4: Function Penarikan Otomatis Batch Kedaluwarsa]
create or replace function proses_batch_kedaluwarsa()
returns integer as $$
declare
    rec record;
    total_botol_expired integer := 0;
begin
    for rec in
        select id_restock, productsid_product, kode_batch, expired_date, sisa_stok_batch, userid_user
        from restocks
        where expired_date is not null
          and expired_date < current_date
          and sisa_stok_batch > 0
          and coalesce(status_batch, 'aktif') = 'aktif'
        for update
    loop
        update products
        set stok_aktual = greatest(0, stok_aktual - rec.sisa_stok_batch)
        where id_product = rec.productsid_product;

        insert into defects (waktu_lapor, kuantitas, keterangan_rusak, productsid_product, userid_user)
        values (
            current_timestamp,
            rec.sisa_stok_batch,
            'Otomatis Sistem: Batch ' || coalesce(rec.kode_batch, '#' || rec.id_restock::text) || ' melewati tanggal kedaluwarsa (' || to_char(rec.expired_date, 'YYYY-MM-DD') || ')',
            rec.productsid_product,
            rec.userid_user
        );

        update restocks
        set sisa_stok_batch = 0,
            status_batch = 'expired'
        where id_restock = rec.id_restock;

        total_botol_expired := total_botol_expired + rec.sisa_stok_batch;
    end loop;

    return total_botol_expired;
end;
$$ language plpgsql;

-- [REQ 5: Data Uji Master Pengguna (Password Default: password)]
insert into users (id_user, nama, jenis_kelamin, username, password, role, email, no_telp)
values
    (2, 'Asep', 'Laki-laki', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'super_admin', 'admin_2@mkpstore.local', null),
    (3, 'Dimas Prasetyo', 'Laki-laki', 'kasir', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'kasir', 'kasir_3@mkpstore.local', null),
    (4, 'Agus Hermawan', 'Laki-laki', 'gudang', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staf_gudang', 'gudang_4@mkpstore.local', null),
    (5, 'Muhammad Toriq Januarsyah', 'Laki-laki', 'toriq123', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'toriqjanuarsyah@gmail.com', '082258466977')
on conflict (id_user) do nothing;

-- [REQ 5: Data Uji Master Kategori Produk]
insert into category (id_category, nama_category)
values
    (6, 'DRIPP Syrup'),
    (7, 'Fruit Pulp'),
    (8, 'Multibev 1L'),
    (9, 'Powder'),
    (10, 'Ramoe'),
    (12, 'DRIPP - Milo'),
    (13, 'IZY')
on conflict (id_category) do nothing;

-- [REQ 5: Data Uji Master Produk Katalog MKP Store]
insert into products (id_product, nama_barang, harga_beli, harga_jual, stok_aktual, categoryid_category)
values
    ('DRP-APL-760', 'DRIPP Apel Malang 760ml', 88000, 111000, 5, 6),
    ('DRP-CRM-760', 'DRIPP Caramel 760ml', 88000, 111000, 4, 6),
    ('DRP-HZN-760', 'DRIPP Hazelnut 760ml', 88000, 111000, 27, 6),
    ('DRP-PLP-BLU', 'DRIPP Fruit Pulp Blueberry 760ml', 132000, 166500, 0, 7),
    ('DRP-PWD-RDV', 'DRIPP Powder Red Velvet 760g', 125000, 156000, 0, 9),
    ('DRP-VNL-760', 'DRIPP Vanilla 760ml', 88000, 111000, 71, 6),
    ('MBV-BTS-1000', 'Multibev Syrup Butterscotch 1L', 63000, 78800, 0, 8),
    ('MLO-013', 'Milo Vanila', 90000, 112000, 69, 12),
    ('PRD-012', 'Seasalt', 93000, 98000, 38, 13),
    ('PRD-013', 'Dancom', 65000, 75000, 38, 9),
    ('QA-01', 'DRIPP Pandan 760ml', 100000, 110000, 28, 6),
    ('RMO-CAN-330', 'Ramoe Original 330ml', 9800, 12500, 100, 10)
on conflict (id_product) do nothing;

-- [REQ 5: Data Uji Master Mitra PT / Pelanggan HORECA]
insert into customers (id_customer, nama_pt, nama_pj, nik_pj, no_telp, alamat_toko, created_at)
values
    (1, 'PT. Kopi Studio Dua Empat (Kopi Studio 24)', 'Hendra Kusuma', '3573011205900001', '081234567801', 'Jl. Soekarno Hatta No. 24, Kec. Lowokwaru, Kota Malang', '2026-11-04 15:31:44'),
    (2, 'CV. Nakoa Nusantara Jaya (Nakoa Cafe)', 'Rizky Pratama', '3573022408920002', '081234567802', 'Jl. Bondowoso No. 14, Gading Kasri, Kec. Klojen, Kota Malang', '2026-11-04 15:31:44'),
    (3, 'PT. Lafayette Kuliner Indonesia (Lafayette Coffee)', 'Melissa Anggraini', '3573031511880003', '081234567803', 'Jl. Semeru No. 2, Oro-oro Dowo, Kec. Klojen, Kota Malang', '2026-11-04 15:31:44'),
    (4, 'CV. Roketto Roastery Malang (Roketto Coffee)', 'Dimas Wahyudi', '3573050903950004', '081234567804', 'Jl. Kendalsari Barat No. 6, Tulusrejo, Kec. Lowokwaru, Kota Malang', '2026-11-04 15:31:44'),
    (5, 'Pelanggan Umum / Walk-In (Retail)', 'Kasir Walk-In', null, '-', 'Pembelian Langsung di Toko MKP Store Malang', '2026-11-04 15:31:44'),
    (6, 'PT. Unggul Jaya', 'Justin Bieber', null, '0890011122233', 'Jl. Kahuripan No 23, Kota Malang', '2026-11-11 11:22:13')
on conflict (id_customer) do nothing;

-- [REQ 5: Data Uji Batch Restock Gudang (Aktif FEFO & Expired)]
insert into restocks (id_restock, waktu_masuk, nama_vendor, kuantitas, productsid_product, userid_user, kode_batch, expired_date, sisa_stok_batch, status_batch)
values
    (4, '2026-11-04 16:02:13', 'PT. Multi Jaya', 2, 'PRD-013', 2, 'BATCH-EXP-202611-01', '2026-11-03', 0, 'expired'),
    (8, '2026-11-18 06:09:31', 'PT. Multi Jaya', 2, 'DRP-PWD-RDV', 2, 'BATCH-MULTI-202611-01', '2026-11-19', 0, 'habis'),
    (9, '2026-11-19 02:23:51', 'PT. Multi Jaya', 20, 'DRP-APL-760', 2, 'BATCH-MULTI-202611-02', '2026-11-20', 0, 'expired'),
    (10, '2026-11-19 10:41:02', 'PT. Multi Jaya', 36, 'QA-01', 2, 'BATCH-MULTI-202611-03', '2026-12-03', 28, 'aktif'),
    (12, '2026-11-20 10:15:00', 'PT. DRIPP Indonesia', 60, 'DRP-VNL-760', 4, 'BATCH-DRP-202611-01', '2027-02-15', 60, 'aktif'),
    (13, '2026-11-22 09:00:00', 'PT. Ramoe Nusantara', 100, 'RMO-CAN-330', 4, 'BATCH-RMO-202611-01', '2027-01-20', 100, 'aktif'),
    (14, '2026-11-24 14:30:00', 'PT. DRIPP Indonesia', 30, 'DRP-HZN-760', 4, 'BATCH-DRP-202611-02', '2027-03-10', 27, 'aktif')
on conflict (id_restock) do nothing;

-- [REQ 5: Data Uji Transaksi POS (Lunas, Piutang TOP, Diskon 2%, Ongkir, Umum & Shopee)]
insert into transactions (id_transaksi, waktu_transaksi, total_harga, userid_user, nama_pelanggan, kontak_pelanggan, status_pembayaran, jatuh_tempo, diskon, customerid_customer, ongkir, sumber_transaksi)
values
    ('TRX-20261111-112329', '2026-11-11 11:23:29', 75000, 2, 'PT. Unggul Jaya', '0890011122233', 1, null, 0, 6, 0, 'Umum'),
    ('TRX-20261125-135333', '2026-11-25 13:53:32', 98000, 2, 'CV. Nakoa Nusantara Jaya (Nakoa Cafe)', '081234567802', 1, null, 0, 2, 0, 'Umum'),
    ('TRX-20261126-092443', '2026-11-26 09:23:56', 5874120, 5, 'Pelanggan Walk-In', '-', 1, null, 119880, 5, 0, 'Shopee'),
    ('TRX-20261126-094326', '2026-11-26 09:43:17', 123000, 2, 'Pelanggan Walk-In', '-', 1, null, 0, 5, 12000, 'Umum'),
    ('TRX-20261130-171140', '2026-11-30 17:10:56', 212000, 2, 'CV. Nakoa Nusantara Jaya (Nakoa Cafe)', '081234567802', 2, '2026-12-14', 10000, 2, 0, 'Shopee')
on conflict (id_transaksi) do nothing;

-- [REQ 5: Data Uji Detail Item Transaksi]
insert into transaction_details (id_detail, kuantitas, subtotal_harga, transactionsid_transaksi, productsid_product)
values
    (6, 1, 75000, 'TRX-20261111-112329', 'PRD-013'),
    (9, 1, 98000, 'TRX-20261125-135333', 'PRD-012'),
    (17, 46, 5106000, 'TRX-20261126-092443', 'DRP-CRM-760'),
    (18, 8, 888000, 'TRX-20261126-092443', 'DRP-APL-760'),
    (20, 1, 111000, 'TRX-20261126-094326', 'DRP-CRM-760'),
    (30, 1, 111000, 'TRX-20261130-171140', 'DRP-APL-760'),
    (31, 1, 111000, 'TRX-20261130-171140', 'DRP-VNL-760')
on conflict (id_detail) do nothing;

-- [REQ 5: Data Uji Defect & Stock Opname]
insert into defects (id_defect, waktu_lapor, kuantitas, keterangan_rusak, productsid_product, userid_user)
values
    (1, '2026-11-04 16:02:43', 2, 'Otomatis Sistem: Batch BATCH-EXP-202611-01 melewati tanggal kedaluwarsa (2026-11-03)', 'PRD-013', 2),
    (3, '2026-11-11 11:25:40', 2, 'Botol pecah saat bongkar rak gudang', 'RMO-CAN-330', 4),
    (8, '2026-11-19 10:47:09', 2, '[Batch: BATCH-MULTI-202611-03] Pecah saat bongkar rak', 'QA-01', 4)
on conflict (id_defect) do nothing;

insert into stock_opname (id_opname, waktu_opname, stok_sistem, stok_fisik, selisih, status_validasi, userid_user, productsid_product)
values
    (1, '2026-11-04 16:00:35', 30, 28, -2, 'Audit Rutin Gudang', 4, 'PRD-013'),
    (3, '2026-11-04 16:03:04', 36, 36, 0, 'Audit Rutin Gudang', 4, 'DRP-CRM-760'),
    (6, '2026-11-11 10:25:04', 28, 27, -1, 'Audit Rutin Gudang', 4, 'DRP-APL-760')
on conflict (id_opname) do nothing;

-- [Sinkronisasi Sequence Serial Setelah Data Uji]
select setval(pg_get_serial_sequence('users', 'id_user'), coalesce((select max(id_user) from users), 1));
select setval(pg_get_serial_sequence('category', 'id_category'), coalesce((select max(id_category) from category), 1));
select setval(pg_get_serial_sequence('customers', 'id_customer'), coalesce((select max(id_customer) from customers), 1));
select setval(pg_get_serial_sequence('transaction_details', 'id_detail'), coalesce((select max(id_detail) from transaction_details), 1));
select setval(pg_get_serial_sequence('restocks', 'id_restock'), coalesce((select max(id_restock) from restocks), 1));
select setval(pg_get_serial_sequence('defects', 'id_defect'), coalesce((select max(id_defect) from defects), 1));
select setval(pg_get_serial_sequence('stock_opname', 'id_opname'), coalesce((select max(id_opname) from stock_opname), 1));

-- [REQ 4: Aktivasi Trigger FEFO Potong Stok Otomatis]
drop trigger if exists trigger_kurangi_stok on transaction_details;
create trigger trigger_kurangi_stok
after insert on transaction_details
for each row
execute function kurangi_stok_otomatis();

/*
-- [REQ 3: Join Multi-Table + GROUP BY + HAVING — Rekap Penjualan Kategori (modules/reports/index.php)]
select
    coalesce(c.id_category, 0) as id_category,
    coalesce(c.nama_category, 'Tanpa Kategori') as nama_category,
    coalesce(sum(case when t.id_transaksi is not null then td.kuantitas else 0 end), 0) as total_unit,
    coalesce(sum(case when t.id_transaksi is not null then td.subtotal_harga else 0 end), 0) as omzet_kotor,
    coalesce(sum(case when t.id_transaksi is not null then td.kuantitas * p.harga_beli else 0 end), 0) as total_hpp,
    coalesce(sum(case when t.id_transaksi is not null then td.subtotal_harga - (td.kuantitas * p.harga_beli) else 0 end), 0) as laba_kotor
from category c
left join products p on p.categoryid_category = c.id_category
left join transaction_details td on td.productsid_product = p.id_product
left join transactions t on td.transactionsid_transaksi = t.id_transaksi
    and t.waktu_transaksi >= '2026-11-01 00:00:00'
    and t.waktu_transaksi < '2026-12-01 00:00:00'
group by c.id_category, c.nama_category
having coalesce(sum(case when t.id_transaksi is not null then td.kuantitas else 0 end), 0) >= 1
order by omzet_kotor desc, c.nama_category asc;

-- [REQ 3: Join Multi-Table + Agregasi 30 Hari — 7 Best Seller POS (modules/transactions/index.php)]
select
    p.id_product,
    p.nama_barang,
    p.harga_jual,
    p.stok_aktual,
    c.nama_category,
    sum(td.kuantitas) as total_terjual
from transaction_details td
join transactions t on td.transactionsid_transaksi = t.id_transaksi
join products p on td.productsid_product = p.id_product
left join category c on p.categoryid_category = c.id_category
where t.waktu_transaksi >= current_timestamp - interval '30 days'
group by p.id_product, p.nama_barang, p.harga_jual, p.stok_aktual, c.nama_category
order by total_terjual desc
limit 7;

-- [REQ 3: Correlated Subquery — Riwayat Transaksi & Total Botol (modules/transactions/history.php)]
select
    t.id_transaksi,
    t.waktu_transaksi,
    t.nama_pelanggan,
    t.sumber_transaksi,
    t.status_pembayaran,
    t.ongkir,
    t.total_harga,
    u.nama as nama_kasir,
    (
        select coalesce(sum(td.kuantitas), 0)
        from transaction_details td
        where td.transactionsid_transaksi = t.id_transaksi
    ) as total_botol
from transactions t
left join users u on t.userid_user = u.id_user
order by t.waktu_transaksi desc, t.id_transaksi desc;

-- [REQ 3: CTE 3 Tahap (WITH) — Ekspor Laporan PDF (modules/reports/process/export_pdf.php)]
with ringkasan_produk as (
    select
        p.id_product,
        p.nama_barang,
        c.id_category,
        coalesce(c.nama_category, 'Umum') as kategori,
        p.harga_beli,
        p.harga_jual,
        coalesce(sum(case when t.id_transaksi is not null then td.kuantitas else 0 end), 0) as unit_terjual,
        coalesce(sum(case when t.id_transaksi is not null then td.subtotal_harga else 0 end), 0) as total_omzet,
        coalesce(sum(case when t.id_transaksi is not null then td.kuantitas * p.harga_beli else 0 end), 0) as total_modal
    from products p
    left join category c on p.categoryid_category = c.id_category
    left join transaction_details td on td.productsid_product = p.id_product
    left join transactions t on td.transactionsid_transaksi = t.id_transaksi
        and t.waktu_transaksi >= '2026-11-01 00:00:00'
        and t.waktu_transaksi < '2026-12-01 00:00:00'
    group by p.id_product, p.nama_barang, c.id_category, c.nama_category, p.harga_beli, p.harga_jual
),
kategori_lolos as (
    select id_category
    from ringkasan_produk
    group by id_category
    having sum(unit_terjual) >= 1
),
evaluasi_margin as (
    select
        rp.id_product,
        rp.nama_barang,
        rp.kategori,
        rp.unit_terjual,
        rp.total_omzet,
        rp.total_modal,
        (rp.total_omzet - rp.total_modal) as laba_kotor
    from ringkasan_produk rp
    inner join kategori_lolos kl on rp.id_category is not distinct from kl.id_category
)
select *
from evaluasi_margin
order by laba_kotor desc, unit_terjual desc, nama_barang asc;

-- [REQ 4: Pemanggilan View — Rincian 5 Item Terbaru (modules/reports/index.php)]
select
    waktu_transaksi,
    id_transaksi,
    nama_barang,
    kuantitas,
    subtotal_harga,
    kasir
from v_laporan_penjualan
where waktu_transaksi >= '2026-11-01 00:00:00'
  and waktu_transaksi < '2026-12-01 00:00:00'
order by waktu_transaksi desc, id_transaksi desc, nama_barang asc
limit 5;

-- [REQ 4: Pemanggilan Function Auto-Expired (modules/inventory/index.php & stock_opname.php)]
select proses_batch_kedaluwarsa();
*/
