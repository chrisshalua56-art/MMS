#!/usr/bin/env python3
"""
MMS Credit Risk ML Training Pipeline (Python Data Science Companion)

Reads fed JSON data (storage/ml/training_data.json) or an external CSV dataset,
applies log1p + Z-score standardization, performs stratified train/validation splitting
and 5-fold cross-validation, trains a balanced L2-regularized Logistic Regression
scorecard (and benchmarks Random Forest & Gradient Boosting when scikit-learn is installed),
computes banking metrics (ROC-AUC, KS Statistic, Brier Score, Log-Loss, F1, optimal threshold),
and exports the model artifact directly to storage/ml/credit_model.json for MMS.
"""

import argparse
import csv
import datetime
import hashlib
import json
import math
import os
import sys

FEATURES = [
    "monthly_income",
    "loan_amount",
    "debt_to_income",
    "savings_balance",
    "savings_to_loan",
    "term_months",
    "kyc_verified",
    "past_late_ratio",
]

LOG_FEATURES = [
    "monthly_income",
    "loan_amount",
    "savings_balance",
]


def transform_val(fname: str, val: float) -> float:
    if fname in LOG_FEATURES:
        return math.log1p(max(0.0, float(val)))
    return float(val)


def compute_roc_auc(probs, labels):
    pairs = sorted(zip(probs, labels), key=lambda x: x[0])
    n = len(pairs)
    pos = sum(1 for _, y in pairs if y == 1)
    neg = n - pos
    if pos == 0 or neg == 0:
        return None
    rank_sum_pos = 0.0
    i = 0
    while i < n:
        j = i
        while j + 1 < n and abs(pairs[j + 1][0] - pairs[i][0]) < 1e-12:
            j += 1
        avg_rank = ((i + 1) + (j + 1)) / 2.0
        for k in range(i, j + 1):
            if pairs[k][1] == 1:
                rank_sum_pos += avg_rank
        i = j + 1
    u = rank_sum_pos - (pos * (pos + 1)) / 2.0
    return round((u / (pos * neg)) * 100.0, 1)


def compute_ks(probs, labels) -> float:
    pos = sum(1 for y in labels if y == 1)
    neg = len(labels) - pos
    if pos == 0 or neg == 0:
        return 0.0
    pairs = sorted(zip(probs, labels), key=lambda x: x[0], reverse=True)
    c_pos = c_neg = 0
    max_ks = 0.0
    for _, y in pairs:
        if y == 1:
            c_pos += 1
        else:
            c_neg += 1
        max_ks = max(max_ks, abs((c_pos / pos) - (c_neg / neg)))
    return round(max_ks * 100.0, 1)


def tune_threshold(probs, labels) -> float:
    best_th = 0.50
    best_f1 = -1.0
    for th_int in range(25, 76, 5):
        th = th_int / 100.0
        tp = fp = fn = 0
        for p, y in zip(probs, labels):
            pred = 1 if p >= th else 0
            if pred == 1 and y == 1:
                tp += 1
            elif pred == 1 and y == 0:
                fp += 1
            elif pred == 0 and y == 1:
                fn += 1
        pr = tp / (tp + fp) if (tp + fp) else 0.0
        rc = tp / (tp + fn) if (tp + fn) else 0.0
        f1 = (2 * pr * rc) / (pr + rc) if (pr + rc) else 0.0
        if f1 > best_f1 or (abs(f1 - best_f1) < 1e-9 and abs(th - 0.50) < abs(best_th - 0.50)):
            best_f1 = f1
            best_th = th
    return best_th


def evaluate_predictions(probs, labels, threshold: float):
    tp = fp = tn = fn = 0
    brier = 0.0
    logloss = 0.0
    for p, y in zip(probs, labels):
        pred = 1 if p >= threshold else 0
        if pred == 1 and y == 1:
            tp += 1
        elif pred == 1 and y == 0:
            fp += 1
        elif pred == 0 and y == 0:
            tn += 1
        else:
            fn += 1
        brier += (p - y) ** 2
        pc = max(1e-7, min(1.0 - 1e-7, p))
        logloss += -(y * math.log(pc) + (1 - y) * math.log(1.0 - pc))

    total = max(1, len(labels))
    acc = round(((tp + tn) / total) * 100, 1)
    prec = round((tp / (tp + fp)) * 100, 1) if (tp + fp) else 0.0
    rec = round((tp / (tp + fn)) * 100, 1) if (tp + fn) else 0.0
    f1 = round((2 * prec * rec) / (prec + rec), 1) if (prec + rec) else 0.0
    return {
        "accuracy": acc,
        "precision": prec,
        "recall": rec,
        "f1_score": f1,
        "roc_auc": compute_roc_auc(probs, labels),
        "ks_statistic": compute_ks(probs, labels),
        "brier_score": round(brier / total, 4),
        "log_loss": round(logloss / total, 4),
        "threshold": threshold,
        "confusion_matrix": {"tp": tp, "fp": fp, "tn": tn, "fn": fn},
    }


def load_records(path: str):
    if not os.path.isfile(path):
        raise FileNotFoundError(f"Input dataset not found: {path}")

    if path.lower().endswith(".json"):
        with open(path, "r", encoding="utf-8") as f:
            data = json.load(f)
        if not isinstance(data, list):
            raise ValueError("JSON dataset must be a list of feature records.")
        return data

    records = []
    with open(path, "r", encoding="utf-8-sig", newline="") as f:
        reader = csv.DictReader(f)
        for row in reader:
            row = {k.strip().lower(): (v.strip() if v is not None else "") for k, v in row.items() if k}
            income = max(0.0, float(row.get("monthly_income", 0) or 0))
            loan_amt = float(row.get("loan_amount", 0) or 0)
            if loan_amt <= 0:
                continue
            savings = max(0.0, float(row.get("savings_balance", 0) or 0))
            term = max(1, int(float(row.get("term_months", 12) or 12)))
            kyc = 1.0 if float(row.get("kyc_verified", 1) or 0) >= 0.5 else 0.0
            past_late = min(1.0, max(0.0, float(row.get("past_late_ratio", 0) or 0)))
            raw_y = str(row.get("defaulted", "")).lower()
            if raw_y not in ("0", "1", "true", "false", "yes", "no"):
                continue
            defaulted = 1 if raw_y in ("1", "true", "yes") else 0

            dti = float(row["debt_to_income"]) if row.get("debt_to_income") else round(loan_amt / max(1.0, income * term), 4)
            sav_ratio = float(row["savings_to_loan"]) if row.get("savings_to_loan") else round(savings / loan_amt, 4)

            records.append({
                "monthly_income": income,
                "loan_amount": loan_amt,
                "debt_to_income": dti,
                "savings_balance": savings,
                "savings_to_loan": sav_ratio,
                "term_months": float(term),
                "kyc_verified": kyc,
                "past_late_ratio": past_late,
                "defaulted": defaulted,
            })
    return records


def train_with_sklearn(records):
    import numpy as np
    from sklearn.ensemble import GradientBoostingClassifier, RandomForestClassifier
    from sklearn.linear_model import LogisticRegression
    from sklearn.model_selection import StratifiedKFold, cross_val_score, train_test_split
    from sklearn.pipeline import make_pipeline
    from sklearn.preprocessing import StandardScaler

    X = np.array([[transform_val(f, r.get(f, 0.0)) for f in FEATURES] for r in records], dtype=float)
    y = np.array([int(r["defaulted"]) for r in records], dtype=int)

    min_class = int(min(np.bincount(y)))
    X_train, X_val, y_train, y_val = train_test_split(
        X, y, test_size=0.2, random_state=42, stratify=y if min_class >= 2 else None
    )

    scaler = StandardScaler()
    X_train_s = scaler.fit_transform(X_train)
    X_val_s = scaler.transform(X_val)

    clf = LogisticRegression(C=1.0, class_weight="balanced", max_iter=1000, random_state=42)
    clf.fit(X_train_s, y_train)

    y_prob = clf.predict_proba(X_val_s)[:, 1].tolist()
    y_val_list = y_val.tolist()
    best_th = tune_threshold(y_prob, y_val_list)
    metrics = evaluate_predictions(y_prob, y_val_list, best_th)

    # 5-Fold Stratified Cross-Validation & Multi-Model Benchmark
    cv_summary = None
    benchmarks = []
    k_folds = 5 if min_class >= 5 and len(y) >= 25 else (3 if min_class >= 3 and len(y) >= 15 else 0)
    if k_folds >= 3:
        skf = StratifiedKFold(n_splits=k_folds, shuffle=True, random_state=42)
        lr_pipe = make_pipeline(StandardScaler(), LogisticRegression(C=1.0, class_weight="balanced", max_iter=1000, random_state=42))
        cv_aucs = cross_val_score(lr_pipe, X, y, cv=skf, scoring="roc_auc")
        cv_f1s = cross_val_score(lr_pipe, X, y, cv=skf, scoring="f1")
        cv_summary = {
            "folds": k_folds,
            "mean_auc": round(float(cv_aucs.mean()) * 100.0, 1),
            "mean_f1": round(float(cv_f1s.mean()) * 100.0, 1),
        }

        candidates = [
            ("Logistic Regression (L2, Balanced)", lr_pipe),
            ("Random Forest (150 trees)", RandomForestClassifier(n_estimators=150, max_depth=6, class_weight="balanced", random_state=42)),
            ("Gradient Boosting", GradientBoostingClassifier(n_estimators=100, max_depth=3, random_state=42)),
        ]
        for name, model in candidates:
            aucs = cross_val_score(model, X, y, cv=skf, scoring="roc_auc")
            f1s = cross_val_score(model, X, y, cv=skf, scoring="f1")
            model.fit(X_train, y_train)
            p_val = model.predict_proba(X_val)[:, 1].tolist()
            benchmarks.append({
                "model": name,
                "cv_roc_auc": round(float(aucs.mean()) * 100.0, 1),
                "cv_f1": round(float(f1s.mean()) * 100.0, 1),
                "val_ks": compute_ks(p_val, y_val_list),
            })

    metrics["cv"] = cv_summary

    return {
        "engine": "Python scikit-learn Balanced LogisticRegression (L2 + log1p)",
        "samples_train": int(len(X_train)),
        "samples_val": int(len(X_val)),
        "decision_threshold": best_th,
        "means": [float(m) for m in scaler.mean_],
        "stds": [float(s) if s > 1e-8 else 1.0 for s in scaler.scale_],
        "weights": [float(w) for w in clf.coef_[0]],
        "bias": float(clf.intercept_[0]),
        "metrics": metrics,
        "benchmarks": benchmarks,
    }


def train_pure_python(records, epochs=700, lr=0.08, l2=0.01):
    def sigmoid(z):
        z = max(-30.0, min(30.0, z))
        return 1.0 / (1.0 + math.exp(-z))

    def det_key(r):
        return hashlib.md5(json.dumps(r, sort_keys=True).encode("utf-8")).hexdigest()

    pos_rows = sorted([r for r in records if int(r["defaulted"]) == 1], key=det_key)
    neg_rows = sorted([r for r in records if int(r["defaulted"]) == 0], key=det_key)
    n = len(records)

    if n >= 20 and len(pos_rows) >= 2 and len(neg_rows) >= 2:
        p_split = max(1, min(len(pos_rows) - 1, int(len(pos_rows) * 0.8)))
        n_split = max(1, min(len(neg_rows) - 1, int(len(neg_rows) * 0.8)))
        train_set = sorted(pos_rows[:p_split] + neg_rows[:n_split], key=det_key)
        val_set = sorted(pos_rows[p_split:] + neg_rows[n_split:], key=det_key)
    else:
        train_set = sorted(pos_rows + neg_rows, key=det_key)
        val_set = train_set

    d = len(FEATURES)

    def fit_split(tr_rows, ep_count):
        m = len(tr_rows)
        raw = [[transform_val(f, r.get(f, 0.0)) for f in FEATURES] for r in tr_rows]
        ys = [int(r["defaulted"]) for r in tr_rows]
        means = [sum(row[j] for row in raw) / m for j in range(d)]
        stds = []
        for j in range(d):
            var = sum((row[j] - means[j]) ** 2 for row in raw) / m
            s = math.sqrt(var)
            stds.append(s if s > 1e-8 else 1.0)
        xs = [[(row[j] - means[j]) / stds[j] for j in range(d)] for row in raw]

        pos_c = max(1, sum(ys))
        neg_c = max(1, m - pos_c)
        w_pos = m / (2.0 * pos_c)
        w_neg = m / (2.0 * neg_c)

        w = [0.0] * d
        b = 0.0
        for _ in range(ep_count):
            gw = [0.0] * d
            gb = 0.0
            for i in range(m):
                z = b + sum(w[j] * xs[i][j] for j in range(d))
                sw = w_pos if ys[i] == 1 else w_neg
                err = (sigmoid(z) - ys[i]) * sw
                gb += err
                for j in range(d):
                    gw[j] += err * xs[i][j]
            b -= lr * (gb / m)
            for j in range(d):
                w[j] -= lr * ((gw[j] / m) + l2 * w[j])
        return means, stds, w, b

    def score_rows(rows, means, stds, w, b):
        out = []
        for r in rows:
            z = b + sum(w[j] * ((transform_val(f, r.get(f, 0.0)) - means[j]) / stds[j]) for j, f in enumerate(FEATURES))
            out.append(sigmoid(z))
        return out

    means, stds, w, b = fit_split(train_set, epochs)
    val_probs = score_rows(val_set, means, stds, w, b)
    val_labels = [int(r["defaulted"]) for r in val_set]
    best_th = tune_threshold(val_probs, val_labels)
    metrics = evaluate_predictions(val_probs, val_labels, best_th)

    k_folds = 5 if min(len(pos_rows), len(neg_rows)) >= 5 and n >= 25 else (3 if min(len(pos_rows), len(neg_rows)) >= 3 and n >= 15 else 0)
    cv_summary = None
    if k_folds >= 3:
        folds = [[] for _ in range(k_folds)]
        for i, row in enumerate(pos_rows):
            folds[i % k_folds].append(row)
        for i, row in enumerate(neg_rows):
            folds[i % k_folds].append(row)
        aucs, f1s = [], []
        for f_idx in range(k_folds):
            f_val = folds[f_idx]
            f_tr = [r for g in range(k_folds) if g != f_idx for r in folds[g]]
            fm, fs, fw, fb = fit_split(f_tr, 400)
            fp = score_rows(f_val, fm, fs, fw, fb)
            fl = [int(r["defaulted"]) for r in f_val]
            ev = evaluate_predictions(fp, fl, best_th)
            if ev["roc_auc"] is not None:
                aucs.append(ev["roc_auc"])
            f1s.append(ev["f1_score"])
        cv_summary = {
            "folds": k_folds,
            "mean_auc": round(sum(aucs) / len(aucs), 1) if aucs else None,
            "mean_f1": round(sum(f1s) / len(f1s), 1) if f1s else 0.0,
        }
    metrics["cv"] = cv_summary

    return {
        "engine": "Python Balanced LogisticRegression (Pure Python + log1p)",
        "samples_train": len(train_set),
        "samples_val": len(val_set),
        "decision_threshold": best_th,
        "means": means,
        "stds": stds,
        "weights": w,
        "bias": b,
        "metrics": metrics,
        "benchmarks": [],
    }


def main():
    parser = argparse.ArgumentParser(description="Train MMS Credit Risk ML Model")
    parser.add_argument("--input", default="storage/ml/training_data.json", help="Path to JSON or CSV training data")
    parser.add_argument("--output", default="storage/ml/credit_model.json", help="Output path for MMS model JSON")
    args = parser.parse_args()

    records = load_records(args.input)
    if len(records) < 10:
        print(f"Error: Need at least 10 records to train (found {len(records)}).", file=sys.stderr)
        sys.exit(1)

    positives = sum(1 for r in records if int(r["defaulted"]) == 1)
    negatives = len(records) - positives
    if positives == 0 or negatives == 0:
        print("Error: Dataset must contain both performing (0) and defaulted (1) rows.", file=sys.stderr)
        sys.exit(1)

    try:
        res = train_with_sklearn(records)
    except ImportError:
        print("Notice: scikit-learn not installed; running stratified pure-Python Logistic Regression fallback.")
        res = train_pure_python(records)

    w_sum = sum(abs(v) for v in res["weights"]) or 1.0
    importance = dict(
        sorted(
            ((FEATURES[j], round((abs(res["weights"][j]) / w_sum) * 100, 1)) for j in range(len(FEATURES))),
            key=lambda kv: kv[1],
            reverse=True,
        )
    )

    history = []
    if os.path.isfile(args.output):
        try:
            with open(args.output, "r", encoding="utf-8") as f:
                history = json.load(f).get("history", [])
        except Exception:
            history = []

    now = datetime.datetime.now().strftime("%Y-%m-%d %H:%M:%S")
    history.append({
        "trained_at": now,
        "samples": len(records),
        "accuracy": res["metrics"]["accuracy"],
        "f1_score": res["metrics"]["f1_score"],
        "roc_auc": res["metrics"]["roc_auc"],
        "engine": res["engine"],
    })

    artifact = {
        "engine": res["engine"],
        "trained_at": now,
        "samples_total": len(records),
        "samples_train": res["samples_train"],
        "samples_val": res["samples_val"],
        "class_balance": {"performing": negatives, "defaulted": positives},
        "decision_threshold": res["decision_threshold"],
        "features": FEATURES,
        "log_features": LOG_FEATURES,
        "means": {FEATURES[j]: round(res["means"][j], 5) for j in range(len(FEATURES))},
        "stds": {FEATURES[j]: round(res["stds"][j], 5) for j in range(len(FEATURES))},
        "weights": {FEATURES[j]: round(res["weights"][j], 5) for j in range(len(FEATURES))},
        "bias": round(res["bias"], 5),
        "feature_importance": importance,
        "metrics": res["metrics"],
        "benchmarks": res.get("benchmarks", []),
        "history": history[-10:],
    }

    os.makedirs(os.path.dirname(os.path.abspath(args.output)), exist_ok=True)
    with open(args.output, "w", encoding="utf-8") as f:
        json.dump(artifact, f, indent=2)

    print(f"Trained with: {res['engine']}")
    print(f"Samples: {len(records)} (Train: {res['samples_train']}, Val: {res['samples_val']})")
    print(f"Optimal Threshold: {res['decision_threshold']}")
    print(f"Metrics: {json.dumps(res['metrics'], indent=2)}")
    if res.get("benchmarks"):
        print(f"Multi-Model Benchmarks: {json.dumps(res['benchmarks'], indent=2)}")
    print(f"Feature Importance (%): {json.dumps(importance, indent=2)}")
    print(f"Saved model artifact -> {args.output}")


if __name__ == "__main__":
    main()
