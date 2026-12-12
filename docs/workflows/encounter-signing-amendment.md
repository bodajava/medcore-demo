# Encounter Signing & Amendment Workflow

## Signing
1. The clinician opens the encounter (draft or in-progress) and clicks **Sign**.
2. The UI shows a confirmation dialog ("Signing locks the encounter permanently. Corrections afterwards require an amendment.").
3. `POST /api/v1/encounters/{uuid}/sign` (permission `encounters.sign`) runs `SignEncounterAction`:
   - Validates the encounter is not already signed/cancelled (`EncounterInvalidTransitionException`, 409).
   - Records `signed_at`, `signed_by`, `ended_at`; status → `signed`.
   - Emits `EncounterSigned` → audit log `emr.encounter_signed`.
4. The UI refreshes; the signed row shows **Amend** / **View** actions only — edit, sign, and cancel are no longer offered.

## Amendment
Amendments are the only way to correct a signed encounter. This preserves the medical-legal record: the original is immutable, the correction is a new revision of the same encounter series.

1. From a signed encounter, the user clicks **Amend**; the workflow dialog opens in amend mode with a mandatory **reason** and the SOAP note pre-filled from the signed version.
2. `POST /api/v1/encounters/{uuid}/amend` (permission `encounters.amend`) runs `AmendEncounterAction`:
   - Validates the source is `signed` (409 otherwise).
   - Creates a new encounter row: same `encounter_number`, `version + 1`, `amended_from_id` = original, status `signed`, `signed_at`/`signed_by` = the amending user.
   - Copies vitals, diagnoses, and procedures from the original so the revision is complete.
   - Emits `EncounterAmended` with `previous_version` → audit log.
3. The UI shows both rows (`v1`, `v2`), each independently expandable. The timeline shows the chain.

## Rules
- The original row is never modified after signing (immutability is enforced by `UpdateEncounterAction` → `SignedEncounterImmutableException`, 409).
- Amendments may only be created from `signed` encounters (no chaining drafts).
- The reason is required (validated by `AmendEncounterRequest`); it appears in audit metadata.

## Frontend
- `encounter-workflow-dialog.tsx`: create/amend modes; amend prefills SOAP from the loaded encounter.
- `encounters-tab.tsx`: per-status actions (Sign/Cancel for non-terminal, Amend/View for signed), sign/cancel confirmation dialogs.
- `use-emr-api.ts`: `useSignEncounter`, `useAmendEncounter`, `useCancelEncounter` invalidate encounter + timeline queries on success.
