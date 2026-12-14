<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_page_is_accessible(): void
    {
        $response = $this->get(route('contact'));

        $response->assertStatus(200);
        $response->assertSee('Send Us a Message');
        $response->assertSee('contactAjaxForm');
        $response->assertDontSee('DigiGo Customer Care & Headquarters');
    }

    public function test_submitting_contact_form_via_ajax_saves_message_and_creates_admin_notification(): void
    {
        $payload = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '01711223344',
            'subject' => 'Subscription Assistance',
            'message' => 'I would like to inquire about the Netflix & Prime bundle validity.',
        ];

        $response = $this->postJson(route('contact.send'), $payload);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        $this->assertDatabaseHas('contact_messages', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '01711223344',
            'subject' => 'Subscription Assistance',
            'status' => 'unread',
        ]);

        $contact = ContactMessage::where('email', 'john@example.com')->first();
        $this->assertNotNull($contact);

        $this->assertDatabaseHas('admin_notifications', [
            'type' => 'contact',
            'title' => 'New Contact Message',
            'link' => route('admin.contacts.show', $contact->id),
            'is_read' => false,
        ]);
    }

    public function test_contact_form_validates_all_required_fields(): void
    {
        $response = $this->postJson(route('contact.send'), []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name', 'email', 'phone', 'subject', 'message']);
    }

    public function test_admin_can_view_contact_messages_list_and_filter_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        ContactMessage::factory()->create(['status' => 'unread', 'name' => 'Alice Unread']);
        ContactMessage::factory()->create(['status' => 'read', 'name' => 'Bob Read']);

        $response = $this->actingAs($admin)->get(route('admin.contacts.index'));

        $response->assertStatus(200);
        $response->assertSee('Alice Unread');
        $response->assertSee('Bob Read');

        // Filter unread
        $unreadResponse = $this->actingAs($admin)->get(route('admin.contacts.index', ['status' => 'unread']));
        $unreadResponse->assertStatus(200);
        $unreadResponse->assertSee('Alice Unread');
        $unreadResponse->assertDontSee('Bob Read');
    }

    public function test_viewing_contact_message_marks_it_as_read(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $contact = ContactMessage::factory()->create(['status' => 'unread']);

        $this->assertTrue($contact->isUnread());

        $response = $this->actingAs($admin)->get(route('admin.contacts.show', $contact->id));

        $response->assertStatus(200);
        $response->assertSee($contact->subject);
        $response->assertSee($contact->email);

        $contact->refresh();
        $this->assertEquals('read', $contact->status);
    }

    public function test_admin_can_toggle_contact_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $contact = ContactMessage::factory()->create(['status' => 'read']);

        $response = $this->actingAs($admin)->post(route('admin.contacts.toggle-status', $contact->id));
        $response->assertRedirect();

        $contact->refresh();
        $this->assertEquals('unread', $contact->status);

        $response = $this->actingAs($admin)->post(route('admin.contacts.toggle-status', $contact->id));
        $response->assertRedirect();

        $contact->refresh();
        $this->assertEquals('read', $contact->status);
    }

    public function test_admin_can_delete_contact_message(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $contact = ContactMessage::factory()->create();

        $response = $this->actingAs($admin)->delete(route('admin.contacts.destroy', $contact->id));
        $response->assertRedirect(route('admin.contacts.index'));

        $this->assertDatabaseMissing('contact_messages', ['id' => $contact->id]);
    }
}
