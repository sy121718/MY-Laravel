# 复购分析 API 接口文档

## 接口信息

**请求方式：** `GET`  
**接口地址：** `/api/woocommerce/customers/repurchaseCustomer`

## 请求参数

| 参数名 | 类型 | 必填 | 说明 |
|--------|------|------|------|
| `start_date` | string | 否 | 分析区间开始时间，格式：Y-m-d（如：2025-09-01） |
| `end_date` | string | 否 | 分析区间结束时间，格式：Y-m-d（如：2025-09-30） |
| `site_id` | int | 否 | 站点ID |

**说明：** 如不传日期参数，默认分析上一个自然月的数据。

## 请求示例

```
GET /api/woocommerce/customers/repurchaseCustomer?start_date=2025-09-01&end_date=2025-09-30
```

## 响应格式

```json
{
    "success": true,
    "code": 200,
    "message": "操作成功",
    "data": {
        "period": {
            "start_date": "2025-09-01",
            "end_date": "2025-09-30"
        },
        "summary": {
            "total_order_customers": 103,
            "total_orders": 105,
            "sales_amount": 8286.19,
            "avg_customer_value": 80.45,
            "overall_repurchase_rate": 1.94
        },
        "new_user": {
            "customer_count": 61,
            "order_count": 62,
            "revenue": 4573.3,
            "multi_order_customers": 1,
            "repurchase_rate": 1.64,
            "list": [
                {
                    "customer_id": 15727,
                    "customer_name": "Dagmar Stahl",
                    "customer_email": "stahl.dagmar@yahoo.de",
                    "first_order_date": "2025-09-30",
                    "order_count": 1,
                    "revenue": 136.77,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15170,
                    "customer_name": "-",
                    "customer_email": "s@villatheme.com",
                    "first_order_date": "2025-09-24",
                    "order_count": 1,
                    "revenue": 132.98,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15691,
                    "customer_name": "Susanne Schwartz",
                    "customer_email": "susanneschwartz10@gmail.com",
                    "first_order_date": "2025-09-22",
                    "order_count": 1,
                    "revenue": 113.97,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15683,
                    "customer_name": "Nadine Langenfeld",
                    "customer_email": "nadinecarsten@tonline.de",
                    "first_order_date": "2025-09-20",
                    "order_count": 1,
                    "revenue": 84.33,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15721,
                    "customer_name": "Manuela Busse-Platzdasch",
                    "customer_email": "ela35esa@freenet.de",
                    "first_order_date": "2025-09-29",
                    "order_count": 1,
                    "revenue": 84.33,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15689,
                    "customer_name": "Andrea Hicken",
                    "customer_email": "andrea.hicken@live.de",
                    "first_order_date": "2025-09-21",
                    "order_count": 2,
                    "revenue": 82.7,
                    "is_repurchase": true
                },
                {
                    "customer_id": 15703,
                    "customer_name": "Ingrid Heyer",
                    "customer_email": "turtle84@gmx.net",
                    "first_order_date": "2025-09-25",
                    "order_count": 1,
                    "revenue": 80.34,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15723,
                    "customer_name": "Sandra Krieger",
                    "customer_email": "sandrasfluegel@gmx.de",
                    "first_order_date": "2025-09-29",
                    "order_count": 1,
                    "revenue": 80.34,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15726,
                    "customer_name": "Romy Samstag",
                    "customer_email": "romy-samstag@hotmail.de",
                    "first_order_date": "2025-09-30",
                    "order_count": 1,
                    "revenue": 80.34,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15662,
                    "customer_name": "Petra  Maetze",
                    "customer_email": "pmaetze@web.de",
                    "first_order_date": "2025-09-04",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15644,
                    "customer_name": "Schlechtweg Michael",
                    "customer_email": "michaschlechtweg@freenet.de",
                    "first_order_date": "2025-09-11",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15666,
                    "customer_name": "Martina Cremer",
                    "customer_email": "tina-cremer@web.de",
                    "first_order_date": "2025-09-11",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15669,
                    "customer_name": "Nadine Kleinert",
                    "customer_email": "nadine.kleinert@gmx.net",
                    "first_order_date": "2025-09-12",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15671,
                    "customer_name": "Jacqueline Köhler",
                    "customer_email": "j-key-85@web.de",
                    "first_order_date": "2025-09-12",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15672,
                    "customer_name": "Darleen Derriu",
                    "customer_email": "Derriu.Darleen@gmx.de",
                    "first_order_date": "2025-09-13",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15673,
                    "customer_name": "Antje Klausmann",
                    "customer_email": "koch.antje@yahoo.de",
                    "first_order_date": "2025-09-14",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15485,
                    "customer_name": "Ioana Larisa Cotoi",
                    "customer_email": "petrumihet@gmail.com",
                    "first_order_date": "2025-09-17",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15676,
                    "customer_name": "Manuela  Sylvester",
                    "customer_email": "manuelabaumann273@gmail.com",
                    "first_order_date": "2025-09-18",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15423,
                    "customer_name": "Agostinho Da silva pereira",
                    "customer_email": "portonovo@t-online.de",
                    "first_order_date": "2025-09-19",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15678,
                    "customer_name": "Jürgen Zschech",
                    "customer_email": "jzschech@gmx.de",
                    "first_order_date": "2025-09-19",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15679,
                    "customer_name": "Christiane Hofmann",
                    "customer_email": "hofmann.tina69@web.de",
                    "first_order_date": "2025-09-20",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15681,
                    "customer_name": "Seliger Heidi",
                    "customer_email": "heidi.seliger@gmsil.com",
                    "first_order_date": "2025-09-20",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15162,
                    "customer_name": "Emine Özcandan",
                    "customer_email": "emineacar1984e.a@gmail.com",
                    "first_order_date": "2025-09-20",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15686,
                    "customer_name": "Ulrike Heißenhuber",
                    "customer_email": "heissenhuber.ulli@web.de",
                    "first_order_date": "2025-09-21",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15687,
                    "customer_name": "Gürkan Giounous-oglu",
                    "customer_email": "giounous@gmail.com",
                    "first_order_date": "2025-09-21",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15699,
                    "customer_name": "Evelyn Tichatzky",
                    "customer_email": "Etichatzky@gmx.de",
                    "first_order_date": "2025-09-23",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15700,
                    "customer_name": "Johanna Henderichs",
                    "customer_email": "johannablankenheim@web.de",
                    "first_order_date": "2025-09-24",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15507,
                    "customer_name": "Jaana Klöppner",
                    "customer_email": "jaana.67@web.de",
                    "first_order_date": "2025-09-24",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 2643,
                    "customer_name": "Allen Z",
                    "customer_email": "az@neafs.com",
                    "first_order_date": "2025-09-25",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15510,
                    "customer_name": "Isabella Döring",
                    "customer_email": "isabelladoring@aol.de",
                    "first_order_date": "2025-09-25",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15171,
                    "customer_name": "Kerstin Schnitter",
                    "customer_email": "grau.k@web.de",
                    "first_order_date": "2025-09-25",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15704,
                    "customer_name": "Viviane Catani",
                    "customer_email": "vivianecatani@gmail.com",
                    "first_order_date": "2025-09-25",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15707,
                    "customer_name": "Nadine Harendza",
                    "customer_email": "nharendza@web.de",
                    "first_order_date": "2025-09-28",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15289,
                    "customer_name": "Bianca Mara",
                    "customer_email": "biancamara@web.de",
                    "first_order_date": "2025-09-28",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15600,
                    "customer_name": "Cornelia Dopmeyer",
                    "customer_email": "c.dopmeyer@web.de",
                    "first_order_date": "2025-09-28",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15713,
                    "customer_name": "Anatolij Kliewer",
                    "customer_email": "ag@aqua-global.com",
                    "first_order_date": "2025-09-28",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15715,
                    "customer_name": "Dagmar Boche",
                    "customer_email": "dieboches@web.de",
                    "first_order_date": "2025-09-29",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15716,
                    "customer_name": "Diana Oesterle",
                    "customer_email": "oesterlediana@yahoo.com",
                    "first_order_date": "2025-09-29",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15717,
                    "customer_name": "Markus Voigt",
                    "customer_email": "markus.-@t-online.de",
                    "first_order_date": "2025-09-29",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15719,
                    "customer_name": "Anne-Katrin Arndt",
                    "customer_email": "annearndt1971@gmail.com",
                    "first_order_date": "2025-09-29",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15722,
                    "customer_name": "Janina Hahn",
                    "customer_email": "jl.hahn03@gmail.com",
                    "first_order_date": "2025-09-29",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15724,
                    "customer_name": "Martina Lange",
                    "customer_email": "hausmeisterservice-lange@web.de",
                    "first_order_date": "2025-09-30",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15725,
                    "customer_name": "Viola Bessin",
                    "customer_email": "elfenmond21@aol.com",
                    "first_order_date": "2025-09-30",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15728,
                    "customer_name": "Nicole Ortwein",
                    "customer_email": "fabianstoecker@web.de",
                    "first_order_date": "2025-09-30",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15483,
                    "customer_name": "Gaby Fink",
                    "customer_email": "ga.fink@t-online.de",
                    "first_order_date": "2025-09-11",
                    "order_count": 1,
                    "revenue": 76.34,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15714,
                    "customer_name": "Barbara Hentschke",
                    "customer_email": "barbarahentschke2@gmail.com",
                    "first_order_date": "2025-09-29",
                    "order_count": 1,
                    "revenue": 76.34,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15692,
                    "customer_name": "Silke Kihr",
                    "customer_email": "silkekihr@aol.com",
                    "first_order_date": "2025-09-22",
                    "order_count": 1,
                    "revenue": 69.99,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15516,
                    "customer_name": "Sophie Theile",
                    "customer_email": "feuerherz12@aol.com",
                    "first_order_date": "2025-09-26",
                    "order_count": 1,
                    "revenue": 69.99,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15521,
                    "customer_name": "Edelgard Jung",
                    "customer_email": "edeljung@icloud.com",
                    "first_order_date": "2025-09-27",
                    "order_count": 1,
                    "revenue": 69.99,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15712,
                    "customer_name": "Birgit Christensen",
                    "customer_email": "birgit-christensen@freenet.de",
                    "first_order_date": "2025-09-28",
                    "order_count": 1,
                    "revenue": 69.99,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15173,
                    "customer_name": "Bianca Lueder-Pichlbauer",
                    "customer_email": "biancalueder@gmx.de",
                    "first_order_date": "2025-09-29",
                    "order_count": 1,
                    "revenue": 69.99,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15533,
                    "customer_name": "Tanja Mies",
                    "customer_email": "nele01084@gmail.com",
                    "first_order_date": "2025-09-30",
                    "order_count": 1,
                    "revenue": 69.99,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15176,
                    "customer_name": "Allan He",
                    "customer_email": "allan@zylopouch.com",
                    "first_order_date": "2025-09-30",
                    "order_count": 1,
                    "revenue": 69.99,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15685,
                    "customer_name": "Inga Krüger",
                    "customer_email": "ikrueger83@gmx.de",
                    "first_order_date": "2025-09-23",
                    "order_count": 1,
                    "revenue": 67.89,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15729,
                    "customer_name": "Dominik Dimanski",
                    "customer_email": "dominik.dimanski@gmail.com",
                    "first_order_date": "2025-09-30",
                    "order_count": 1,
                    "revenue": 56.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15664,
                    "customer_name": "Marina Heine",
                    "customer_email": "m.heine63@t-online.de",
                    "first_order_date": "2025-09-11",
                    "order_count": 1,
                    "revenue": 46.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15643,
                    "customer_name": "Ya lin",
                    "customer_email": "mlldpbexjc@iubridge.com",
                    "first_order_date": "2025-09-12",
                    "order_count": 1,
                    "revenue": 46.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15690,
                    "customer_name": "Steffen Ondracek",
                    "customer_email": "ondracek_steffen@web.de",
                    "first_order_date": "2025-09-22",
                    "order_count": 1,
                    "revenue": 46.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15706,
                    "customer_name": "Nina Achenbach-Müller",
                    "customer_email": "nina.achenbachmueller@gmail.com",
                    "first_order_date": "2025-09-27",
                    "order_count": 1,
                    "revenue": 46.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15661,
                    "customer_name": "frank peppinghaus",
                    "customer_email": "peppi04@gmx.de",
                    "first_order_date": "2025-09-04",
                    "order_count": 1,
                    "revenue": 36.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15538,
                    "customer_name": "Anne-Katrin Arndt",
                    "customer_email": "annearndt1971@gmail.com",
                    "first_order_date": "2025-09-30",
                    "order_count": 1,
                    "revenue": 36.35,
                    "is_repurchase": false
                }
            ]
        },
        "old_user": {
            "customer_count": 42,
            "order_count": 43,
            "revenue": 3712.89,
            "multi_order_customers": 1,
            "list": [
                {
                    "customer_id": 15398,
                    "customer_name": "Brigitta Dohmen-Freier",
                    "customer_email": "brigitta040564@googlemail.com",
                    "first_order_date": "2025-08-03",
                    "order_count": 1,
                    "revenue": 266.33,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15711,
                    "customer_name": "Nicole Saewe",
                    "customer_email": "inline_78@yahoo.de",
                    "first_order_date": "2025-07-14",
                    "order_count": 1,
                    "revenue": 206.95,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15392,
                    "customer_name": "Marlene Hala",
                    "customer_email": "marlenehala@gmail.com",
                    "first_order_date": "2025-08-03",
                    "order_count": 1,
                    "revenue": 201.49,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15488,
                    "customer_name": "Jan militzer",
                    "customer_email": "militzer1988@gmail.com",
                    "first_order_date": "2025-08-10",
                    "order_count": 2,
                    "revenue": 146.67,
                    "is_repurchase": true
                },
                {
                    "customer_id": 15648,
                    "customer_name": "Katrin Isenberg",
                    "customer_email": "",
                    "first_order_date": "2025-08-23",
                    "order_count": 1,
                    "revenue": 132.98,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15548,
                    "customer_name": "Dominique Schleusner",
                    "customer_email": "dominique.schleusner@gmail.com",
                    "first_order_date": "2025-08-14",
                    "order_count": 1,
                    "revenue": 125.37,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15565,
                    "customer_name": "Ewelina Borchert",
                    "customer_email": "evela0208@yahoo.de",
                    "first_order_date": "2025-08-15",
                    "order_count": 1,
                    "revenue": 113.97,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15506,
                    "customer_name": "Alexander Nodenski",
                    "customer_email": "fandango2000@gmx.de",
                    "first_order_date": "2025-08-12",
                    "order_count": 1,
                    "revenue": 109.98,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15480,
                    "customer_name": "Roland Möllnitz",
                    "customer_email": "roland.moellnitz@web.de",
                    "first_order_date": "2025-08-10",
                    "order_count": 1,
                    "revenue": 86.34,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15545,
                    "customer_name": "Stefanie Bethke",
                    "customer_email": "Stefanie.hoeller@gmx.net",
                    "first_order_date": "2025-08-14",
                    "order_count": 1,
                    "revenue": 86.34,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15497,
                    "customer_name": "Ulrike Marschik",
                    "customer_email": "ulrike.marschik@gmx.de",
                    "first_order_date": "2025-08-11",
                    "order_count": 1,
                    "revenue": 84.33,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15489,
                    "customer_name": "Frank Reinebeck",
                    "customer_email": "frankreinebeck@aol.com",
                    "first_order_date": "2025-08-10",
                    "order_count": 1,
                    "revenue": 80.34,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15503,
                    "customer_name": "Elke Fritz",
                    "customer_email": "elkefritz70@web.de",
                    "first_order_date": "2025-08-21",
                    "order_count": 1,
                    "revenue": 80.34,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15484,
                    "customer_name": "Susanne Kuhbrügge",
                    "customer_email": "s.kuhbruegge@gmx.de",
                    "first_order_date": "2025-08-10",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15486,
                    "customer_name": "Dirk Faber",
                    "customer_email": "df73@gmx.de",
                    "first_order_date": "2025-08-10",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15259,
                    "customer_name": "Kohne Beate",
                    "customer_email": "beate-kohne@gmx.de",
                    "first_order_date": "2025-07-26",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15492,
                    "customer_name": "sandra thorn",
                    "customer_email": "sandra@frankthorn.de",
                    "first_order_date": "2025-08-11",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15495,
                    "customer_name": "Tanja Diem",
                    "customer_email": "tanja-diem@web.de",
                    "first_order_date": "2025-08-11",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15499,
                    "customer_name": "Ute Passauer",
                    "customer_email": "ute1169@aol.com",
                    "first_order_date": "2025-08-11",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15500,
                    "customer_name": "Stefanie Zemelka",
                    "customer_email": "Stefaniezemelka@web.de",
                    "first_order_date": "2025-08-11",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15501,
                    "customer_name": "Manfred Brand",
                    "customer_email": "brand77manni@gmx.de",
                    "first_order_date": "2025-08-11",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15494,
                    "customer_name": "Anja Besta-Waldvogel",
                    "customer_email": "angie70@gmx.de",
                    "first_order_date": "2025-08-11",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15504,
                    "customer_name": "Melanie Kaltenbach",
                    "customer_email": "Melanie.Kaltenbach@web.de",
                    "first_order_date": "2025-08-12",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15509,
                    "customer_name": "Anna Maria Assiongbon",
                    "customer_email": "mariaaadeleo@gmail.com",
                    "first_order_date": "2025-08-12",
                    "order_count": 1,
                    "revenue": 76.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15513,
                    "customer_name": "Suthan Nadarajah",
                    "customer_email": "suthizid@yahoo.de",
                    "first_order_date": "2025-08-12",
                    "order_count": 1,
                    "revenue": 73.98,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15511,
                    "customer_name": "Oleksii Buzhorskyi",
                    "customer_email": "alexhana71@gmail.com",
                    "first_order_date": "2025-08-12",
                    "order_count": 1,
                    "revenue": 69.99,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15517,
                    "customer_name": "Daniel Sili",
                    "customer_email": "Sili@gmx.info",
                    "first_order_date": "2025-08-13",
                    "order_count": 1,
                    "revenue": 69.99,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15172,
                    "customer_name": "Jessica Schneider",
                    "customer_email": "baerchenschweers@web.de",
                    "first_order_date": "2025-07-23",
                    "order_count": 1,
                    "revenue": 69.99,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15519,
                    "customer_name": "Elina Dusdal",
                    "customer_email": "eli2006pika@gmx.de",
                    "first_order_date": "2025-08-13",
                    "order_count": 1,
                    "revenue": 69.99,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15522,
                    "customer_name": "Bianca Daum",
                    "customer_email": "bianca.daum@me.com",
                    "first_order_date": "2025-08-13",
                    "order_count": 1,
                    "revenue": 69.99,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15523,
                    "customer_name": "Mona Rashidi",
                    "customer_email": "mona.rashidi@web.de",
                    "first_order_date": "2025-08-13",
                    "order_count": 1,
                    "revenue": 69.99,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15525,
                    "customer_name": "Jens Wenzel",
                    "customer_email": "jp.wenzel@t-online.de",
                    "first_order_date": "2025-08-13",
                    "order_count": 1,
                    "revenue": 69.99,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15526,
                    "customer_name": "Vera Dinser",
                    "customer_email": "pommesoma@gmail.com",
                    "first_order_date": "2025-08-13",
                    "order_count": 1,
                    "revenue": 69.99,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15536,
                    "customer_name": "Dana Graupeter",
                    "customer_email": "bellasaphira@web.de",
                    "first_order_date": "2025-08-14",
                    "order_count": 1,
                    "revenue": 69.99,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15534,
                    "customer_name": "Eva Hiersemann (compass hair)",
                    "customer_email": "eva0612@gmx.net",
                    "first_order_date": "2025-08-14",
                    "order_count": 1,
                    "revenue": 69.99,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15537,
                    "customer_name": "Dina Lange",
                    "customer_email": "dinaok23@gmail.com",
                    "first_order_date": "2025-08-14",
                    "order_count": 1,
                    "revenue": 69.99,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15175,
                    "customer_name": "Ricarda Ruepp",
                    "customer_email": "Ricarda.Krupa@gmx.de",
                    "first_order_date": "2025-07-23",
                    "order_count": 1,
                    "revenue": 69.99,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15452,
                    "customer_name": "Mandy Jennifer Stoiber",
                    "customer_email": "stoiber-mandy@gmx.de",
                    "first_order_date": "2025-08-07",
                    "order_count": 1,
                    "revenue": 52.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15649,
                    "customer_name": "Katrin Isenberg",
                    "customer_email": "Isi.Ka@gmx.De",
                    "first_order_date": "2025-08-25",
                    "order_count": 1,
                    "revenue": 46.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15277,
                    "customer_name": "Simone Bechlenberg",
                    "customer_email": "simone_bechlenberg@web.de",
                    "first_order_date": "2025-07-27",
                    "order_count": 1,
                    "revenue": 46.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15520,
                    "customer_name": "Natalia Lock",
                    "customer_email": "nata0774@web.de",
                    "first_order_date": "2025-08-13",
                    "order_count": 1,
                    "revenue": 46.35,
                    "is_repurchase": false
                },
                {
                    "customer_id": 15535,
                    "customer_name": "Kristina Bukaeva",
                    "customer_email": "kristinabu@hotmail.de",
                    "first_order_date": "2025-08-14",
                    "order_count": 1,
                    "revenue": 46.35,
                    "is_repurchase": false
                }
            ]
        }
    },
    "timestamp": 1763443647
}
```

## 字段说明

### period（分析周期）
| 字段名 | 类型 | 说明 |
|--------|------|------|
| `start_date` | string | 分析开始日期 |
| `end_date` | string | 分析结束日期 |

### summary（汇总数据）
| 字段名 | 类型 | 说明 |
|--------|------|------|
| `total_order_customers` | int | 总下单客户数 |
| `total_orders` | int | 总订单数 |
| `sales_amount` | float | 销售总额 |
| `avg_customer_value` | float | 平均客户价值 |
| `overall_repurchase_rate` | float | 总复购率（%） |

### new_user（新用户数据）
| 字段名 | 类型 | 说明 |
|--------|------|------|
| `customer_count` | int | 新用户数量（首购在分析区间内） |
| `order_count` | int | 新用户订单数 |
| `revenue` | float | 新用户销售额 |
| `multi_order_customers` | int | 复购新用户数（当月购买≥2次） |
| `repurchase_rate` | float | 新用户复购率（%） |

### old_user（老用户数据）
| 字段名 | 类型 | 说明 |
|--------|------|------|
| `customer_count` | int | 老用户数量（首购在分析区间外） |
| `order_count` | int | 老用户订单数 |
| `revenue` | float | 老用户销售额 |
| `multi_order_customers` | int | 复购老用户数（当月购买≥2次） |

### list（客户列表，用于表格展示）
| 字段名 | 类型 | 说明 |
|--------|------|------|
| `customer_id` | int | 客户ID |
| `customer_name` | string | 客户姓名 |
| `customer_email` | string | 客户邮箱 |
| `first_order_date` | string | 首购日期 |
| `order_count` | int | 分析区间内的订单数 |
| `revenue` | float | 分析区间内的销售额 |
| `is_repurchase` | bool | 是否复购（订单数≥2） |

**说明：** 
- 新用户列表在 `new_user.list` 中，老用户列表在 `old_user.list` 中，两者分开返回
- 列表按销售额降序排序，可用于表格展示

## 说明

- **新用户**：首次购买时间在分析区间内的用户
- **老用户**：首次购买时间在分析区间外的用户
- **复购率**：当月购买≥2次的用户数 / 当月下单用户数 × 100%
- **表格数据**：`list` 字段包含所有客户的详细信息，可用于表格展示
