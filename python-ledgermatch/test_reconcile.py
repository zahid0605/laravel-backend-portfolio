import unittest
from fastapi.testclient import TestClient
from app import app
from reconcile import reconcile, InputError

I = "invoice_id,amount\nA,100.00\nB,200.00\nC,10.00\nD,50.00"
P = "payment_id,invoice_id,amount\nP1,A,40.00\nP2,A,60.00\nP3,B,100.00\nP4,C,12.00\nP5,X,5.00"

class ReconcileTests(unittest.TestCase):
    def test_statuses_and_totals(self):
        r = reconcile(I, P)
        self.assertEqual([x["status"] for x in r["invoices"]], ["Paid", "Partial", "Overpaid", "Unpaid"])
        self.assertEqual(r["summary"]["outstanding"], "150.00")
        self.assertEqual(r["summary"]["overpayments"], "2.00")
        self.assertEqual(r["summary"]["unmatched_received"], "5.00")
        self.assertEqual(r["summary"]["received"], "217.00")
    def test_duplicate_payment_rejected(self):
        with self.assertRaisesRegex(InputError, "duplicate payment"):
            reconcile(I, P+"\nP1,B,2.00")
    def test_duplicate_invoice_rejected(self):
        with self.assertRaisesRegex(InputError, "duplicate invoice"):
            reconcile(I+"\nA,1", P)
    def test_bad_amount_rejected(self):
        for value in ["-1", "1.001", "NaN", "1e6", "Infinity"]:
            with self.subTest(value=value), self.assertRaises(InputError):
                reconcile("invoice_id,amount\nA,"+value, P)
    def test_exact_decimal_arithmetic(self):
        r = reconcile("invoice_id,amount\nA,0.30", "payment_id,invoice_id,amount\nP1,A,0.10\nP2,A,0.20")
        self.assertEqual(r["invoices"][0]["status"], "Paid")
    def test_wrong_headers_and_columns(self):
        for csv in ["id,total\nA,1", "invoice_id,amount\nA,1,extra"]:
            with self.assertRaises(InputError):
                reconcile(csv,P)
    def test_invalid_identifier(self):
        with self.assertRaises(InputError):
            reconcile("invoice_id,amount\n=1+1,1", P)
    def test_size_limit(self):
        with self.assertRaises(InputError):
            reconcile("x"*300001,P)
    def test_row_limit(self):
        with self.assertRaises(InputError):
            reconcile("invoice_id,amount\n"+"\n".join(f"I{i},1" for i in range(2001)),P)
    def test_empty(self):
        r = reconcile("invoice_id,amount", "payment_id,invoice_id,amount")
        self.assertEqual(r["summary"]["invoices"],0)

class APITests(unittest.TestCase):
    def setUp(self): self.client = TestClient(app)
    def test_ui_and_health(self):
        self.assertEqual(self.client.get("/").status_code,200)
        self.assertEqual(self.client.get("/health").json(),{"status":"ok"})
    def test_success(self):
        r=self.client.post("/api/reconcile",json={"invoices_csv":I,"payments_csv":P})
        self.assertEqual(r.status_code,200)
        self.assertEqual(r.json()["summary"]["exceptions"],4)
    def test_validation(self):
        r=self.client.post("/api/reconcile",json={"invoices_csv":"bad","payments_csv":P})
        self.assertEqual(r.status_code,422)

if __name__ == "__main__": unittest.main()
