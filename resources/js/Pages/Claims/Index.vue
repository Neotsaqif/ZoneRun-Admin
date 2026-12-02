<script setup>
import { computed, ref } from "vue";
import { Link, router, useForm } from "@inertiajs/vue3";
import AdminLayout from "../../Layouts/AdminLayout.vue";
import MapView from "../../Components/MapView.vue";
import Modal from "../../Components/Modal.vue";
import Pagination from "../../Components/Pagination.vue";
import StatusBadge from "../../Components/StatusBadge.vue";
import { area, when } from "../../format";

const props = defineProps({ claims: Object, status: String });

const tabs = [
  ["pending", "Pending"],
  ["accepted", "Accepted"],
  ["rejected", "Rejected"],
];
const current = ref(null);
const rejecting = ref(false);
const approving = ref(false);
const form = useForm({ reject_reason: "" });

const polygons = computed(() =>
  current.value
    ? [
        {
          id: current.value.id,
          geometry: current.value.geometry,
          color: current.value.color,
        },
      ]
    : [],
);

function open(c) {
  current.value = c;
  rejecting.value = false;
  form.reset();
  form.clearErrors();
}
function close() {
  current.value = null;
}
function approve() {
  if (approving.value) return; // ignore a second click while the first request is still running
  approving.value = true;
  router.post(
    `/admin/claims/${current.value.id}/approve`,
    {},
    {
      preserveScroll: true,
      onSuccess: close,
      onFinish: () => (approving.value = false),
    },
  );
}
function reject() {
  form.post(`/admin/claims/${current.value.id}/reject`, {
    preserveScroll: true,
    onSuccess: close,
  });
}
</script>

<template>
  <AdminLayout title="Claim review">
    <div class="mb-3 zr-tabs">
      <Link
        v-for="[k, l] in tabs"
        :key="k"
        :href="`/admin/claims?status=${k}`"
        :class="{ active: status === k }"
        >{{ l }}</Link
      >
    </div>

    <div class="zr-card">
      <div v-for="c in claims.data" :key="c.id" class="zr-row flex-wrap">
        <span class="zr-dot" :style="{ background: c.color }"></span>
        <div class="flex-grow-1">
          <div class="fw-semibold">{{ c.user }} · {{ area(c.area) }}</div>
          <div class="small zr-muted">
            <template v-if="c.status !== 'pending'">{{
              c.reject_reason
            }}</template>
            <template v-else>{{
              c.flag_reason || "No reason recorded"
            }}</template>
            · {{ when(c.created_at) }}
          </div>
        </div>
        <Link
          v-if="c.activity_id"
          :href="`/admin/activities/${c.activity_id}`"
          class="btn btn-sm btn-outline-secondary"
          >Run</Link
        >
        <button
          class="btn btn-sm"
          :class="
            status === 'pending' ? 'btn-primary' : 'btn-outline-secondary'
          "
          @click="open(c)"
        >
          {{ status === "pending" ? "Review" : "Preview" }}
        </button>
      </div>
      <div v-if="!claims.data.length" class="zr-card-body zr-muted">
        No {{ status }} claims.
      </div>
      <Pagination :links="claims.links" />
    </div>

    <Modal :show="!!current" title="Review claim" wide @close="close">
      <template v-if="current">
        <MapView :polygons="polygons" height="320px" />
        <div class="d-flex justify-content-between align-items-center mt-3">
          <div>
            <div class="fw-semibold">
              {{ current.user }} · {{ area(current.area) }}
            </div>
            <div class="small zr-muted">{{ current.flag_reason }}</div>
          </div>
          <StatusBadge :status="status" />
        </div>
        <div v-if="rejecting" class="mt-3">
          <label class="form-label" for="reason">Why is it rejected?</label>
          <input
            id="reason"
            v-model="form.reject_reason"
            class="form-control"
            :class="{ 'is-invalid': form.errors.reject_reason }"
            placeholder="For example: GPS jumped between two points"
          />
          <div class="invalid-feedback">{{ form.errors.reject_reason }}</div>
        </div>
      </template>
      <template #footer>
        <template v-if="status === 'pending'">
          <template v-if="!rejecting">
            <button
              class="btn btn-outline-danger"
              :disabled="approving"
              @click="rejecting = true"
            >
              Reject
            </button>
            <button class="btn btn-lime" :disabled="approving" @click="approve">
              {{ approving ? "Approving…" : "Approve claim" }}
            </button>
          </template>
          <template v-else>
            <button
              class="btn btn-outline-secondary"
              @click="rejecting = false"
            >
              Back
            </button>
            <button
              class="btn btn-danger"
              :disabled="form.processing"
              @click="reject"
            >
              Reject claim
            </button>
          </template>
        </template>
        <button v-else class="btn btn-outline-secondary" @click="close">
          Close
        </button>
      </template>
    </Modal>
  </AdminLayout>
</template>
